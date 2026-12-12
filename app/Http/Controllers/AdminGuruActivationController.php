<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Guru;
use App\Models\GuruActivation;
use App\Services\GuruActivationCodeService;
use App\Services\GuruActivationExcelExporter;
use App\Services\ActivityLogger;
use App\Services\AccessControlService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class AdminGuruActivationController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        if (!in_array($status, ['aktif', 'belum_aktif', 'admin'], true)) {
            $status = '';
        }

        $adminRoleByNip = $this->adminRoleByNip();

        $guruQuery = Guru::with('activation');

        if ($status === 'aktif') {
            $guruQuery->where('is_active', true);

            if ($adminRoleByNip !== []) {
                $guruQuery->whereNotIn('nip', array_keys($adminRoleByNip));
            }
        } elseif ($status === 'belum_aktif') {
            $guruQuery->where('is_active', false);

            if ($adminRoleByNip !== []) {
                $guruQuery->whereNotIn('nip', array_keys($adminRoleByNip));
            }
        } elseif ($status === 'admin') {
            if ($adminRoleByNip === []) {
                $guruQuery->whereRaw('1 = 0');
            } else {
                $guruQuery->whereIn('nip', array_keys($adminRoleByNip));
            }
        }

        if ($search !== '') {
            $guruQuery->where(function ($query) use ($search) {
                $query->where('nama_lengkap', 'like', '%'.$search.'%')
                    ->orWhere('nip', 'like', '%'.$search.'%');
            });
        }

        $gurus = $guruQuery
            ->orderBy('nama_lengkap')
            ->paginate(5)
            ->withQueryString();

        $pendingQuery = Guru::where('is_active', false);

        if ($adminRoleByNip !== []) {
            $pendingQuery->whereNotIn('nip', array_keys($adminRoleByNip));
        }

        $jumlahBelumAktif = $pendingQuery->count();

        return view('admin.guru-aktivasi.index', compact(
            'gurus',
            'jumlahBelumAktif',
            'search',
            'status',
            'adminRoleByNip'
        ));
    }

    public function exportAll(
        GuruActivationCodeService $codes,
        GuruActivationExcelExporter $excel,
        ActivityLogger $logger
    ) {
        $adminRoleByNip = $this->adminRoleByNip();
        $pendingQuery = Guru::where('is_active', false);

        if ($adminRoleByNip !== []) {
            $pendingQuery->whereNotIn('nip', array_keys($adminRoleByNip));
        }

        return $this->export(
            $pendingQuery->orderBy('nama_lengkap')->get(),
            $codes,
            $excel,
            $logger
        );
    }

    public function exportOne(
        Guru $guru,
        GuruActivationCodeService $codes,
        GuruActivationExcelExporter $excel,
        ActivityLogger $logger
    ) {
        abort_if($guru->is_active || $this->adminRoleForGuru($guru), 404);

        return $this->export(collect([$guru]), $codes, $excel, $logger);
    }

    public function deactivate(Guru $guru, ActivityLogger $logger)
    {
        abort_if($this->adminRoleForGuru($guru), 404);

        if (! $guru->is_active) {
            return back()->with('error', 'Akun guru tersebut sudah nonaktif.');
        }

        DB::transaction(function () use ($guru, $logger) {
            $lockedGuru = Guru::whereKey($guru->id)->lockForUpdate()->firstOrFail();

            if ($this->adminRoleForGuru($lockedGuru)) {
                abort(404);
            }

            $before = ['is_active' => $lockedGuru->is_active];
            $lockedGuru->forceFill([
                'is_active' => false,
                'remember_token' => Str::random(60),
            ])->save();

            GuruActivation::where('guru_id', $lockedGuru->id)->delete();
            $logger->record('guru.deactivated', $lockedGuru, $before, [
                'is_active' => false,
            ]);
        });

        return back()->with('success', 'Akun guru berhasil dinonaktifkan. Data guru tetap tersimpan.');
    }

    private function adminRoleByNip(): array
    {
        $roles = [];
        $access = app(AccessControlService::class);

        foreach (Admin::query()->get() as $admin) {
            if (! $access->canLoginAdmin($admin)) {
                continue;
            }

            $guru = $admin->resolvedGuru();
            $roleLabel = $access->roleLabelForAdmin($admin);

            foreach ([$admin->nip, $admin->username, $guru?->nip] as $identity) {
                $identity = trim((string) $identity);

                if ($identity !== '' && ctype_digit($identity)) {
                    $roles[$identity] = $roleLabel;
                }
            }
        }

        return $roles;
    }

    private function adminRoleForGuru(Guru $guru): ?string
    {
        $admin = Admin::query()->where('guru_id', $guru->id)->first();

        if (! $admin) {
            $admin = Admin::query()
                ->whereNull('guru_id')
                ->where(fn ($query) => $query->where('nip', $guru->nip)
                    ->orWhere('username', $guru->nip))
                ->first();
        }

        if (! $admin) {
            return null;
        }

        $access = app(AccessControlService::class);

        return $access->canLoginAdmin($admin) ? $access->roleLabelForAdmin($admin) : null;
    }

    private function export(
        Collection $gurus,
        GuruActivationCodeService $codes,
        GuruActivationExcelExporter $excel,
        ActivityLogger $logger
    ) {
        if ($gurus->isEmpty()) {
            return back()->with('error', 'Tidak ada akun guru yang menunggu aktivasi.');
        }

        try {
            $workbook = DB::transaction(function () use ($gurus, $codes, $excel, $logger) {
                $rows = [];

                foreach ($gurus as $candidate) {
                    $guru = Guru::whereKey($candidate->id)->lockForUpdate()->first();

                    if (! $guru || $guru->is_active) {
                        continue;
                    }

                    $activationCode = $codes->issue($guru, (int) session('admin_id'));
                    $logger->record('guru.activation_code.issued', $guru, null, [
                        'guru_id' => $guru->id,
                        'expires_at' => $guru->activation()->value('expires_at'),
                    ]);

                    $rows[] = [
                        'nip' => $guru->nip,
                        'nama_lengkap' => $guru->nama_lengkap,
                        'kode_aktivasi' => $activationCode,
                    ];
                }

                return $rows === [] ? null : $excel->make($rows);
            });
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'Kode aktivasi gagal dibuat. Silakan coba kembali.');
        }

        if ($workbook === null) {
            return back()->with('error', 'Tidak ada akun guru yang menunggu aktivasi.');
        }

        $filename = $gurus->count() === 1
            ? 'kode-aktivasi-'.$gurus->first()->nip.'.xlsx'
            : 'kode-aktivasi-guru-'.now()->format('Ymd-His').'.xlsx';

        return response($workbook, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
