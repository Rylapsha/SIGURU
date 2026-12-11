<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Guru;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminAccountLinkService
{
    public function __construct(private ActivityLogger $activityLogger)
    {
    }

    public function linkGuru(Guru $guru): Admin
    {
        return DB::transaction(function () use ($guru) {
            $lockedGuru = Guru::query()->whereKey($guru->id)->lockForUpdate()->firstOrFail();
            $matches = Admin::query()
                ->where(fn ($query) => $query->where('guru_id', $lockedGuru->id)
                    ->orWhere('nip', $lockedGuru->nip)
                    ->orWhere('username', $lockedGuru->nip))
                ->lockForUpdate()
                ->get();

            if ($matches->contains(fn (Admin $match) => $match->guru_id
                && (int) $match->guru_id !== (int) $lockedGuru->id)) {
                throw ValidationException::withMessages(['guru_id' => 'NIP tersebut sudah terhubung ke identitas guru lain. Periksa data akun pengelola terlebih dahulu.']);
            }

            if ($matches->count() > 1) {
                throw ValidationException::withMessages(['guru_id' => 'Ditemukan lebih dari satu akun pengelola dengan NIP tersebut. Rapikan data duplikat sebelum menghubungkan akun.']);
            }

            $admin = $matches->first();

            if ($admin && $admin->guru_id && (int) $admin->guru_id !== (int) $lockedGuru->id) {
                throw ValidationException::withMessages(['guru_id' => 'Akun pengelola tersebut sudah terhubung dengan identitas guru lain.']);
            }

            if ($admin) {
                if (! $admin->guru_id) {
                    $before = ['guru_id' => null];
                    $admin->update(['guru_id' => $lockedGuru->id]);
                    $this->activityLogger->record('admin.account.linked', $admin, $before, [
                        'guru_id' => $lockedGuru->id,
                        'nip' => $lockedGuru->nip,
                    ]);
                }

                return $admin->fresh();
            }

            $admin = Admin::query()->create([
                'username' => $lockedGuru->nip,
                'password' => $lockedGuru->password,
                'role' => 'pengelola',
                'nama_lengkap' => $lockedGuru->nama_lengkap,
                'nip' => $lockedGuru->nip,
                'golongan' => $lockedGuru->golongan,
                'mata_pelajaran' => $lockedGuru->mata_pelajaran,
                'foto' => $lockedGuru->foto,
                'tanggal_lahir' => $lockedGuru->tanggal_lahir,
                'guru_id' => $lockedGuru->id,
            ]);

            $this->activityLogger->record('admin.account.linked', $admin, null, [
                'guru_id' => $lockedGuru->id,
                'nip' => $lockedGuru->nip,
                'nama_lengkap' => $lockedGuru->nama_lengkap,
            ]);

            return $admin;
        });
    }
}
