<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['10' => '7', '11' => '8', '12' => '9'] as $kelasLama => $kelasBaru) {
            DB::table('dokumens')
                ->where('kelas', $kelasLama)
                ->update(['kelas' => $kelasBaru]);
        }
    }

    public function down(): void
    {
        foreach (['7' => '10', '8' => '11', '9' => '12'] as $kelasBaru => $kelasLama) {
            DB::table('dokumens')
                ->where('kelas', $kelasBaru)
                ->update(['kelas' => $kelasLama]);
        }
    }
};
