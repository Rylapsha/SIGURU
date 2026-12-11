<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('academic_year', 9)->unique();
            $table->timestamps();
        });

        $years = DB::table('dokumens')
            ->whereNotNull('tahun_ajaran')
            ->distinct()
            ->pluck('tahun_ajaran');
        $activeYear = DB::table('school_settings')
            ->where('key', 'academic_year')
            ->value('value');

        if ($activeYear) {
            $years->push($activeYear);
        }

        $timestamp = now();

        foreach ($years->unique() as $year) {
            if (! preg_match('/^(\d{4})\/(\d{4})$/', (string) $year, $matches)
                || (int) $matches[2] !== (int) $matches[1] + 1) {
                continue;
            }

            DB::table('academic_years')->insertOrIgnore([
                'academic_year' => $year,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_years');
    }
};
