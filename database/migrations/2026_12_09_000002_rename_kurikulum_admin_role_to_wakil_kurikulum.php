<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('admins')
            ->where('role', 'kurikulum')
            ->update(['role' => 'wakil_kurikulum']);
    }

    public function down(): void
    {
        DB::table('admins')
            ->where('role', 'wakil_kurikulum')
            ->update(['role' => 'kurikulum']);
    }
};
