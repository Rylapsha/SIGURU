<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('dokumens')
            ->where('jenis_dokumen', 'AP')
            ->update(['jenis_dokumen' => 'CP']);
    }

    public function down(): void
    {
        DB::table('dokumens')
            ->where('jenis_dokumen', 'CP')
            ->update(['jenis_dokumen' => 'AP']);
    }
};
