<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $principalCount = DB::table('admins')->where('role', 'kepala_sekolah')->count();
        $curriculumAdminCount = DB::table('admins')->whereIn('role', ['wakil_kurikulum', 'kurikulum'])->count();

        if ($principalCount > 1 || $curriculumAdminCount > 1) {
            throw new RuntimeException('Selesaikan penetapan role admin ganda sebelum migration tata kelola dijalankan.');
        }

        $duplicateAdminNips = DB::table('admins')
            ->whereNotNull('nip')
            ->whereIn('nip', DB::table('gurus')->select('nip'))
            ->select('nip')
            ->groupBy('nip')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('nip');

        if ($duplicateAdminNips->isNotEmpty()) {
            throw new RuntimeException(
                'Selesaikan akun pengelola duplikat untuk NIP guru sebelum migration tata kelola dijalankan: '
                .$duplicateAdminNips->implode(', ')
            );
        }

        Schema::table('admins', function (Blueprint $table) {
            $table->foreignId('guru_id')->nullable()->unique()->constrained('gurus')->nullOnDelete();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_assignable')->default(false);
            $table->boolean('is_system')->default(true);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name', 150);
            $table->string('group', 80);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 150);
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->boolean('is_system')->default(true);
            $table->timestamps();
        });

        Schema::create('position_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->constrained()->restrictOnDelete();
            $table->foreignId('admin_id')->constrained('admins')->restrictOnDelete();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->nullable()->index();
            $table->foreignId('appointed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('ended_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->index(['position_id', 'starts_at', 'ends_at']);
            $table->index(['admin_id', 'starts_at', 'ends_at']);
        });

        Schema::create('user_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('gurus')->restrictOnDelete();
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->foreignId('granted_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('revoked_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->dateTime('granted_at');
            $table->dateTime('revoked_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->index(['guru_id', 'role_id', 'revoked_at']);
            $table->index(['granted_by', 'granted_at']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->foreignId('actor_guru_id')->nullable()->constrained('gurus')->nullOnDelete();
            $table->string('actor_name', 150)->nullable();
            $table->string('actor_nip', 30)->nullable();
            $table->string('action', 120)->index();
            $table->string('subject_type', 120)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
            $table->index(['actor_admin_id', 'created_at']);
            $table->index(['actor_guru_id', 'created_at']);
        });

        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('value', 100);
            $table->foreignId('updated_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        $this->seedAccessCatalog();
        $this->linkExistingAdminTeacherRecords();
        $this->backfillLegacyPositions();
        $this->seedAcademicPeriod();
    }

    private function seedAccessCatalog(): void
    {
        $now = now();
        $roles = [
            ['slug' => 'guru', 'name' => 'Guru', 'description' => 'Hak dasar akun guru.', 'is_assignable' => false],
            ['slug' => 'admin_utama', 'name' => 'Administrator Utama', 'description' => 'Hak yang berasal dari jabatan Kepala Sekolah.', 'is_assignable' => false],
            ['slug' => 'admin_kurikulum', 'name' => 'Administrator Kurikulum', 'description' => 'Hak yang berasal dari jabatan Wakasek Kurikulum.', 'is_assignable' => false],
            ['slug' => 'pengelola_supervisi', 'name' => 'Pengelola Supervisi', 'description' => 'Hak tambahan yang diberikan melalui penugasan.', 'is_assignable' => true],
            ['slug' => 'pengelola_dokumen', 'name' => 'Pengelola Dokumen', 'description' => 'Hak tambahan yang diberikan melalui penugasan.', 'is_assignable' => true],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['slug' => $role['slug']],
                [...$role, 'is_system' => true, 'updated_at' => $now, 'created_at' => $now]
            );
        }

        $permissions = [
            'admin.dashboard.view' => ['Lihat dashboard admin', 'dashboard'],
            'admin.profile.self' => ['Kelola profil sendiri', 'profil'],
            'admin.users.view' => ['Lihat pengguna', 'pengguna'],
            'admin.users.manage' => ['Kelola pengguna', 'pengguna'],
            'admin.users.activation' => ['Kelola aktivasi akun guru', 'pengguna'],
            'admin.positions.manage' => ['Kelola jabatan', 'tata-kelola'],
            'admin.positions.remove_principal' => ['Cabut jabatan Kepala Sekolah', 'tata-kelola'],
            'admin.assignments.manage' => ['Kelola penugasan tambahan', 'tata-kelola'],
            'admin.access.manage' => ['Kelola role dan permission', 'tata-kelola'],
            'admin.supervision.manage' => ['Kelola supervisi', 'supervisi'],
            'admin.documents.manage' => ['Kelola dokumen', 'dokumen'],
            'admin.agenda.manage' => ['Kelola agenda kegiatan', 'agenda'],
            'admin.subjects.manage' => ['Kelola mata pelajaran', 'kurikulum'],
            'admin.audit.view' => ['Melihat riwayat aktivitas', 'tata-kelola'],
            'admin.settings.manage' => ['Mengelola pengaturan sekolah', 'pengaturan'],
            'guru.dashboard.view' => ['Lihat dashboard guru', 'guru'],
            'guru.profile.self' => ['Kelola profil pribadi', 'guru'],
            'guru.documents.self' => ['Kelola dokumen pribadi', 'guru'],
            'guru.supervision.self' => ['Lihat supervisi pribadi', 'guru'],
        ];

        foreach ($permissions as $slug => [$name, $group]) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $slug],
                ['name' => $name, 'group' => $group, 'updated_at' => $now, 'created_at' => $now]
            );
        }

        $rolePermissions = [
            'guru' => ['guru.dashboard.view', 'guru.profile.self', 'guru.documents.self', 'guru.supervision.self'],
            'admin_utama' => array_values(array_diff(array_keys($permissions), ['admin.positions.remove_principal'])),
            'admin_kurikulum' => [
                'admin.dashboard.view', 'admin.profile.self', 'admin.users.view', 'admin.users.activation',
                'admin.settings.manage', 'admin.positions.manage', 'admin.positions.remove_principal',
                'admin.supervision.manage', 'admin.agenda.manage', 'admin.subjects.manage',
            ],
            'pengelola_supervisi' => ['admin.dashboard.view', 'admin.profile.self', 'admin.supervision.manage'],
            'pengelola_dokumen' => ['admin.dashboard.view', 'admin.profile.self', 'admin.documents.manage'],
        ];

        foreach ($rolePermissions as $roleSlug => $permissionSlugs) {
            $roleId = DB::table('roles')->where('slug', $roleSlug)->value('id');

            foreach (array_unique($permissionSlugs) as $permissionSlug) {
                $permissionId = DB::table('permissions')->where('slug', $permissionSlug)->value('id');
                DB::table('permission_role')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ]);
            }
        }

        foreach ([
            ['slug' => 'kepala_sekolah', 'name' => 'Kepala Sekolah', 'role' => 'admin_utama'],
            ['slug' => 'wakil_kurikulum', 'name' => 'Wakil Kepala Sekolah Bidang Kurikulum', 'role' => 'admin_kurikulum'],
        ] as $position) {
            DB::table('positions')->updateOrInsert(
                ['slug' => $position['slug']],
                [
                    'name' => $position['name'],
                    'role_id' => DB::table('roles')->where('slug', $position['role'])->value('id'),
                    'is_system' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    private function linkExistingAdminTeacherRecords(): void
    {
        DB::table('admins')
            ->whereNull('guru_id')
            ->whereNotNull('nip')
            ->orderBy('id')
            ->get(['id', 'nip'])
            ->each(function ($admin): void {
                $guruId = DB::table('gurus')->where('nip', $admin->nip)->value('id');

                if ($guruId) {
                    DB::table('admins')->where('id', $admin->id)->update(['guru_id' => $guruId]);
                }
            });
    }

    private function backfillLegacyPositions(): void
    {
        foreach (['kepala_sekolah', 'wakil_kurikulum', 'kurikulum'] as $legacyRole) {
            $positionSlug = $legacyRole === 'kepala_sekolah' ? 'kepala_sekolah' : 'wakil_kurikulum';
            $positionId = DB::table('positions')->where('slug', $positionSlug)->value('id');

            foreach (DB::table('admins')->where('role', $legacyRole)->get() as $admin) {
                $exists = DB::table('position_assignments')
                    ->where('admin_id', $admin->id)
                    ->where('position_id', $positionId)
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('position_assignments')->insert([
                    'position_id' => $positionId,
                    'admin_id' => $admin->id,
                    'starts_at' => $admin->created_at ?? now(),
                    'reason' => 'Migrasi penetapan role admin lama.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function seedAcademicPeriod(): void
    {
        $jakartaNow = Carbon::now('Asia/Jakarta');
        $startYear = $jakartaNow->month >= 7 ? $jakartaNow->year : $jakartaNow->year - 1;
        $settings = [
            'academic_year' => $startYear.'/'.($startYear + 1),
            'semester' => $jakartaNow->month >= 7 ? '1' : '2',
        ];

        foreach ($settings as $key => $value) {
            DB::table('school_settings')->insertOrIgnore([
                'key' => $key,
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_settings');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('handover_requests');
        Schema::dropIfExists('user_assignments');
        Schema::dropIfExists('position_assignments');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');

        Schema::table('admins', function (Blueprint $table) {
            $table->dropForeign(['guru_id']);
            $table->dropUnique(['guru_id']);
            $table->dropColumn('guru_id');
        });
    }
};
