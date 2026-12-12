<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Guru;
use App\Models\Position;
use App\Models\PositionAssignment;
use App\Models\UserAssignment;
use App\Services\AdminAccountLinkService;
use App\Services\ActivityLogger;
use App\Services\AssignmentGovernanceService;
use App\Services\PositionGovernanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminAccountController extends Controller
{
    public function index(Request $request)
    {
        $activePositionAdminIds = PositionAssignment::query()
            ->whereNull('cancelled_at')
            ->where('starts_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->select('admin_id');
        $adminAccounts = Admin::query()->with(['linkedGuru', 'guru', 'positionAssignments.position'])
            ->whereIn('id', $activePositionAdminIds)
            ->orderBy('nama_lengkap')->get();
        $availableGurus = Guru::query()
            ->where('is_active', true)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nip', 'nama_lengkap', 'golongan', 'mata_pelajaran', 'is_active']);

        if ($request->expectsJson()) {
            return response()->json([
                'admin_accounts' => $adminAccounts,
                'available_gurus' => $availableGurus,
            ]);
        }

        return view('admin.tata-kelola.akun-pengelola', compact('adminAccounts', 'availableGurus'));
    }

    public function linkGuru(
        Request $request,
        AdminAccountLinkService $linker,
        PositionGovernanceService $positions
    )
    {
        $data = $request->validate([
            'guru_id' => ['required', 'integer', 'exists:gurus,id'],
            'position_slug' => ['required', 'in:kepala_sekolah,wakil_kurikulum'],
        ]);
        $guru = Guru::findOrFail($data['guru_id']);

        abort_unless($guru->is_active, 422, 'Akun guru harus aktif sebelum dihubungkan sebagai akun pengelola.');

        $admin = DB::transaction(function () use ($guru, $data, $linker, $positions) {
            $position = Position::query()
                ->where('slug', $data['position_slug'])
                ->lockForUpdate()
                ->firstOrFail();

            $isOccupied = PositionAssignment::query()
                ->where('position_id', $position->id)
                ->whereNull('cancelled_at')
                ->where('starts_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->lockForUpdate()
                ->exists();

            if ($isOccupied) {
                throw ValidationException::withMessages([
                    'position_slug' => 'Jabatan '.$position->name.' sudah diisi.',
                ]);
            }

            $admin = $linker->linkGuru($guru);
            $this->setPosition($admin, $data['position_slug'], $positions);

            return $admin;
        });

        if ($request->expectsJson()) {
            return response()->json(['admin_account' => $admin->load('linkedGuru')], 201);
        }

        return redirect()->route('admin.governance.accounts.index')
            ->with('success', 'Jabatan '.$this->positionLabel($data['position_slug']).' berhasil ditetapkan.');
    }

    public function destroy(
        Admin $admin,
        PositionGovernanceService $positions,
        AssignmentGovernanceService $assignments,
        ActivityLogger $logger
    ) {
        $actor = Admin::findOrFail(session('admin_id'));

        DB::transaction(function () use ($admin, $actor, $positions, $assignments, $logger): void {
            $activeAssignments = PositionAssignment::query()
                ->with('position')
                ->where('admin_id', $admin->id)
                ->whereNull('cancelled_at')
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->lockForUpdate()->get();

            if ($activeAssignments->contains(fn ($assignment) => $assignment->position?->slug === 'kepala_sekolah'
                && $assignment->starts_at <= now())) {
                throw ValidationException::withMessages(['admin_account' => 'Kepala Sekolah aktif harus memindahkan jabatan terlebih dahulu.']);
            }

            foreach ($activeAssignments as $assignment) {
                $positions->end($assignment, $actor, 'Jabatan dicabut melalui menu Akun Pengelola.');
            }

            $guru = $this->activateLinkedGuru($admin);

            if ($guru) {
                $activeRoles = UserAssignment::query()
                    ->where('guru_id', $guru->id)
                    ->whereNull('revoked_at')->whereNull('cancelled_at')
                    ->where('granted_at', '<=', now())->lockForUpdate()->get();

                foreach ($activeRoles as $assignment) {
                    $assignments->revoke($assignment, $actor, 'Akses pengelola dicabut melalui menu Akun Pengelola.');
                }
            }

            $logger->record('admin.account.access_removed', $admin, ['access' => 'aktif'], ['access' => 'dicabut']);
        });

        return redirect()->route('admin.governance.accounts.index')
            ->with('success', 'Akses pengelola berhasil dicabut. Akun guru dapat digunakan kembali sebagai guru.');
    }

    public function removePrincipalPosition(Admin $admin, PositionGovernanceService $positions)
    {
        $actor = Admin::findOrFail(session('admin_id'));

        DB::transaction(function () use ($admin, $actor, $positions): void {
            $position = Position::query()
                ->where('slug', 'kepala_sekolah')
                ->lockForUpdate()
                ->firstOrFail();

            $activeAssignments = PositionAssignment::query()
                ->where('admin_id', $admin->id)
                ->where('position_id', $position->id)
                ->whereNull('cancelled_at')
                ->where('starts_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->lockForUpdate()
                ->get();

            if ($activeAssignments->isEmpty()) {
                throw ValidationException::withMessages([
                    'admin_account' => 'Jabatan Kepala Sekolah aktif tidak ditemukan untuk akun ini.',
                ]);
            }

            foreach ($activeAssignments as $assignment) {
                $positions->end(
                    $assignment,
                    $actor,
                    'Jabatan Kepala Sekolah dicabut melalui menu Akun Pengelola oleh Wakasek Kurikulum.'
                );
            }

            $hasActiveManagementPosition = PositionAssignment::query()
                ->where('admin_id', $admin->id)
                ->whereNull('cancelled_at')
                ->where('starts_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->whereHas('position', fn ($query) => $query->whereIn('slug', ['kepala_sekolah', 'wakil_kurikulum']))
                ->exists();

            if (! $hasActiveManagementPosition) {
                $this->activateLinkedGuru($admin);
            }
        });

        return redirect()->route('admin.governance.accounts.index')
            ->with('success', 'Jabatan Kepala Sekolah berhasil dihapus. Akun guru dapat digunakan kembali sebagai guru.');
    }

    private function setPosition(
        Admin $target,
        string $positionSlug,
        PositionGovernanceService $positions
    ): void {
        $actor = Admin::findOrFail(session('admin_id'));
        $position = Position::query()->where('slug', $positionSlug)->firstOrFail();
        $alreadyAssigned = PositionAssignment::query()
            ->where('position_id', $position->id)
            ->where('admin_id', $target->id)
            ->whereNull('cancelled_at')
            ->where('starts_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->exists();

        if ($alreadyAssigned) {
            return;
        }

        $positions->appoint(
            $position,
            $target,
            Carbon::now('Asia/Jakarta')->utc(),
            $actor,
            'Penetapan melalui menu Akun Pengelola.',
            replaceCurrent: false
        );
    }

    private function positionLabel(string $positionSlug): string
    {
        return match ($positionSlug) {
            'kepala_sekolah' => 'Kepala Sekolah',
            'wakil_kurikulum' => 'Wakasek Kurikulum',
            default => 'pengelola',
        };
    }

    private function activateLinkedGuru(Admin $admin): ?Guru
    {
        $linkedGuru = $admin->resolvedGuru();

        if (! $linkedGuru) {
            return null;
        }

        $guru = Guru::query()->whereKey($linkedGuru->id)->lockForUpdate()->first();

        if ($guru && ! $guru->is_active) {
            $guru->forceFill(['is_active' => true])->save();
        }

        return $guru;
    }
}
