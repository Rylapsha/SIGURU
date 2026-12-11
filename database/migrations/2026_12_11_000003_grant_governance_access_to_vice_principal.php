<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('permissions')->insertOrIgnore([
            'slug' => 'admin.positions.remove_principal',
            'name' => 'Cabut jabatan Kepala Sekolah',
            'group' => 'tata-kelola',
            'description' => 'Mencabut jabatan Kepala Sekolah dari akun pengelola.',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $roleId = DB::table('roles')->where('slug', 'admin_kurikulum')->value('id');

        foreach (['admin.settings.manage', 'admin.positions.remove_principal'] as $permissionSlug) {
            $permissionId = DB::table('permissions')->where('slug', $permissionSlug)->value('id');

            if ($roleId && $permissionId) {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ]);
            }
        }
    }

    public function down(): void
    {
        $roleId = DB::table('roles')->where('slug', 'admin_kurikulum')->value('id');
        $permissionId = DB::table('permissions')->where('slug', 'admin.positions.remove_principal')->value('id');

        if ($roleId && $permissionId) {
            DB::table('permission_role')
                ->where('role_id', $roleId)
                ->where('permission_id', $permissionId)
                ->delete();
        }

        DB::table('permissions')->where('slug', 'admin.positions.remove_principal')->delete();

        $settingsPermissionId = DB::table('permissions')->where('slug', 'admin.settings.manage')->value('id');

        if ($roleId && $settingsPermissionId) {
            DB::table('permission_role')
                ->where('role_id', $roleId)
                ->where('permission_id', $settingsPermissionId)
                ->delete();
        }
    }
};
