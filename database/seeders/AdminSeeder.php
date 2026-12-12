<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Position;
use App\Models\PositionAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'username' => '196801261990032005',
                'legacy_username' => 'admin',
                'nama_lengkap' => 'ARLYDA SHOUNARA',
                'nip' => '196801261990032005',
                'role' => 'kepala_sekolah',
            ],
            [
                'username' => '198504162024212019',
                'legacy_username' => 'kurikulum',
                'nama_lengkap' => 'RAHMI NUR SALAMAH',
                'nip' => '198504162024212019',
                'role' => 'wakil_kurikulum',
            ],
        ];

        foreach ($accounts as $account) {
            $existing = Admin::where('username', $account['username'])->first()
                ?? Admin::where('username', $account['legacy_username'])->first()
                ?? Admin::where('role', $account['role'])->first();

            $attributes = [
                'username' => $account['username'],
                'role' => $account['role'],
                'nama_lengkap' => $account['nama_lengkap'],
                'nip' => $account['nip'],
                'password' => $existing?->password ?? Hash::make(Str::random(64)),
            ];

            $admin = Admin::updateOrCreate(
                ['username' => $existing?->username ?? $account['username']],
                $attributes
            );

            if (! Schema::hasTable('position_assignments') || ! Schema::hasTable('positions')) {
                continue;
            }

            if (PositionAssignment::query()->where('admin_id', $admin->id)->exists()) {
                continue;
            }

            $positionSlug = $account['role'] === 'kepala_sekolah'
                ? 'kepala_sekolah'
                : 'wakil_kurikulum';
            $position = Position::query()->where('slug', $positionSlug)->first();

            if (! $position) {
                continue;
            }

            $occupied = PositionAssignment::query()
                ->where('position_id', $position->id)
                ->whereNull('cancelled_at')
                ->where('starts_at', '<=', now())
                ->where(fn($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->exists();

            if (! $occupied) {
                PositionAssignment::query()->create([
                    'position_id' => $position->id,
                    'admin_id' => $admin->id,
                    'starts_at' => $admin->created_at ?? now(),
                    'reason' => 'Penetapan awal dari seeder admin.',
                ]);
            }
        }
    }
}
