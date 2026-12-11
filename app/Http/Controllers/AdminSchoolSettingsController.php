<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Services\ActivityLogger;
use App\Services\SchoolSettingsService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class AdminSchoolSettingsController extends Controller
{
    public function show(Request $request, SchoolSettingsService $settings)
    {
        $period = $settings->activePeriod();
        $academicYears = $settings->academicYearHistory();

        if ($request->expectsJson()) {
            return response()->json($period);
        }

        return view('admin.tata-kelola.pengaturan', compact('period', 'academicYears'));
    }

    public function update(Request $request, SchoolSettingsService $settings, ActivityLogger $logger)
    {
        $data = $request->validate([
            'academic_year' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', 'in:1,2'],
        ]);

        [$start, $end] = array_map('intval', explode('/', $data['academic_year']));

        if ($end !== $start + 1) {
            throw ValidationException::withMessages([
                'academic_year' => 'Tahun ajaran harus terdiri dari dua tahun berurutan.',
            ]);
        }

        [$before, $after] = DB::transaction(function () use ($settings, $data, $logger) {
            $before = $settings->activePeriod();
            $settings->updatePeriod(
                $data['academic_year'],
                $data['semester'],
                Admin::find(session('admin_id'))
            );
            $after = $settings->activePeriod();
            $logger->record('school.settings.updated', null, $before, $after);

            return [$before, $after];
        });

        if ($request->expectsJson()) {
            return response()->json($after);
        }

        return redirect()->route('admin.governance.settings.show')->with('success', 'Tahun ajaran dan semester aktif berhasil diperbarui.');
    }

    public function destroyAcademicYear(int $id, Request $request, SchoolSettingsService $settings, ActivityLogger $logger)
    {
        $academicYear = $settings->deleteAcademicYear($id);
        $logger->record('school.academic_year.deleted', null, ['academic_year' => $academicYear], null);

        if ($request->expectsJson()) {
            return response()->json(['academic_year' => $academicYear]);
        }

        return redirect()->route('admin.governance.settings.show')
            ->with('success', 'Tahun ajaran '.$academicYear.' berhasil dihapus dari riwayat.');
    }
}
