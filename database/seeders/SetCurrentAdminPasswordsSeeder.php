<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\PositionAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class SetCurrentAdminPasswordsSeeder extends Seeder
{
    public function run(): void
    {
        $assignments = PositionAssignment::query()
            ->with(['admin', 'position'])
            ->whereNull('cancelled_at')
            ->where('starts_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->whereHas('position', fn ($query) => $query->whereIn('slug', ['kepala_sekolah', 'wakil_kurikulum']))
            ->get();

        $accounts = [];

        foreach ($assignments as $assignment) {
            $admin = $assignment->admin;
            $guru = $admin?->resolvedGuru();

            if (! $admin || ! $guru) {
                continue;
            }

            $accounts[$admin->id] ??= [
                'admin' => $admin,
                'guru' => $guru,
                'positions' => [],
            ];
            $accounts[$admin->id]['positions'][] = $assignment->position?->name;
        }

        if ($accounts === []) {
            $this->command?->warn('Tidak ditemukan akun guru tertaut dengan jabatan pengelola aktif. Tidak ada kata sandi yang diubah.');

            return;
        }

        if (! $this->command) {
            throw new RuntimeException('Jalankan seeder ini melalui perintah php artisan db:seed.');
        }

        $passwordHashes = [];

        foreach ($accounts as $account) {
            $admin = $account['admin'];
            $guru = $account['guru'];
            $positionNames = implode(', ', array_unique(array_filter($account['positions'])));
            $label = $guru->nama_tanpa_gelar.' ('.$guru->nip.') - '.$positionNames;
            $password = $this->command->secret('Kata sandi baru untuk '.$label.':');
            $confirmation = $this->command->secret('Ulangi kata sandi untuk '.$label.':');

            if (! is_string($password) || $password === '' || strlen($password) < 8) {
                $this->command->error('Kata sandi harus terdiri dari minimal 8 karakter. Tidak ada kata sandi yang diubah.');

                return;
            }

            if (! is_string($confirmation) || ! hash_equals($password, $confirmation)) {
                $this->command->error('Konfirmasi kata sandi tidak cocok. Tidak ada kata sandi yang diubah.');

                return;
            }

            $passwordHashes[$admin->id] = Hash::make($password);
            unset($password, $confirmation);
        }

        DB::transaction(function () use ($passwordHashes): void {
            foreach ($passwordHashes as $adminId => $passwordHash) {
                $admin = Admin::query()->whereKey($adminId)->lockForUpdate()->firstOrFail();
                $admin->forceFill(['password' => $passwordHash])->save();
            }
        });

        $this->command->info('Kata sandi akun Admin untuk guru yang sedang menjabat berhasil diperbarui. Kata sandi akun Guru tidak diubah.');
    }
}
