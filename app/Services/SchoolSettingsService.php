<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\SchoolSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SchoolSettingsService
{
    public function activePeriod(): array
    {
        $settings = SchoolSetting::query()
            ->whereIn('key', ['academic_year', 'semester'])
            ->pluck('value', 'key');

        return [
            'academic_year' => $settings->get('academic_year', $this->defaultAcademicYear()),
            'semester' => $settings->get('semester', Carbon::now('Asia/Jakarta')->month >= 7 ? '1' : '2'),
        ];
    }

    public function availableAcademicYears(): Collection
    {
        $activeYear = $this->activePeriod()['academic_year'];

        return DB::table('academic_years')
            ->orderBy('academic_year')
            ->pluck('academic_year')
            ->push($activeYear)
            ->filter()
            ->unique()
            ->sort()
            ->values();
    }

    public function academicYearHistory(): Collection
    {
        return DB::table('academic_years')
            ->leftJoin('dokumens', 'dokumens.tahun_ajaran', '=', 'academic_years.academic_year')
            ->select('academic_years.id', 'academic_years.academic_year')
            ->selectRaw('COUNT(dokumens.id) as documents_count')
            ->groupBy('academic_years.id', 'academic_years.academic_year')
            ->orderBy('academic_years.academic_year')
            ->get();
    }

    public function deleteAcademicYear(int $id): string
    {
        return DB::transaction(function () use ($id): string {
            $year = DB::table('academic_years')->where('id', $id)->lockForUpdate()->first();

            if (! $year) {
                throw new \Illuminate\Database\Eloquent\ModelNotFoundException();
            }

            if ($year->academic_year === $this->activePeriod()['academic_year']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'academic_year' => 'Tahun ajaran aktif tidak dapat dihapus.',
                ]);
            }

            if (DB::table('dokumens')->where('tahun_ajaran', $year->academic_year)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'academic_year' => 'Tahun ajaran ini masih digunakan oleh dokumen dan tidak dapat dihapus.',
                ]);
            }

            DB::table('academic_years')->where('id', $id)->delete();

            return $year->academic_year;
        });
    }

    public function updatePeriod(string $academicYear, string $semester, ?Admin $actor): void
    {
        DB::transaction(function () use ($academicYear, $semester, $actor): void {
            $previousYear = $this->activePeriod()['academic_year'];
            $timestamp = now();

            foreach ([$previousYear, $academicYear] as $year) {
                DB::table('academic_years')->insertOrIgnore([
                    'academic_year' => $year,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            }

            foreach ([
                'academic_year' => $academicYear,
                'semester' => $semester,
            ] as $key => $value) {
                SchoolSetting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $value, 'updated_by' => $actor?->id]
                );
            }
        });
    }

    private function defaultAcademicYear(): string
    {
        $jakartaNow = Carbon::now('Asia/Jakarta');
        $startYear = $jakartaNow->month >= 7 ? $jakartaNow->year : $jakartaNow->year - 1;

        return $startYear.'/'.($startYear + 1);
    }
}
