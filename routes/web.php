<?php

use App\Http\Controllers\AdminAgendaKegiatanController;
use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminGuruActivationController;
use App\Http\Controllers\AdminGuruController;
use App\Http\Controllers\AdminKomentarDokumenController;
use App\Http\Controllers\AdminMataPelajaranController;
use App\Http\Controllers\AdminProfileController;
use App\Http\Controllers\AdminSchoolSettingsController;
use App\Http\Controllers\AdminSupervisiController;
use App\Http\Controllers\Auth\GuruActivationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\GuruProfileController;
use App\Http\Controllers\GuruNotificationController;
use App\Http\Controllers\SupervisiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Login
|--------------------------------------------------------------------------
*/

Route::get('/aktivasi-akun', [GuruActivationController::class, 'create'])
    ->name('guru.activation.create');

Route::post('/aktivasi-akun', [GuruActivationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('guru.activation.store');

Route::get('/aktivasi-akun/password', [GuruActivationController::class, 'password'])
    ->name('guru.activation.password');

Route::post('/aktivasi-akun/password', [GuruActivationController::class, 'complete'])
    ->middleware('throttle:10,1')
    ->name('guru.activation.complete');

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/login', [LoginController::class, 'login'])
    ->name('login.process');

// Logout Guru dan Admin
Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout');

// Halaman awal aplikasi
Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

/*
|--------------------------------------------------------------------------
| Dashboard Guru
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['teacher', 'permission:guru.dashboard.view'])
    ->name('dashboard');

Route::middleware('teacher')->group(function () {

    Route::get('/notifikasi/{notification}', [GuruNotificationController::class, 'open'])
        ->whereUuid('notification')
        ->name('notifikasi.open')
        ->middleware('permission:guru.dashboard.view');

    Route::post('/notifikasi/baca-semua', [GuruNotificationController::class, 'markAllRead'])
        ->name('notifikasi.read-all')
        ->middleware('permission:guru.dashboard.view');

    // Profil Guru
    Route::get('/profil', [GuruProfileController::class, 'index'])
        ->name('profil')
        ->middleware('permission:guru.profile.self');

    Route::get('/profil/edit', [GuruProfileController::class, 'edit'])
        ->name('profil.edit')
        ->middleware('permission:guru.profile.self');

    Route::get('/profil/foto', [GuruProfileController::class, 'showFoto'])
        ->name('profil.foto.show')
        ->middleware('permission:guru.profile.self');

    Route::put('/profil/foto', [GuruProfileController::class, 'updateFoto'])
        ->name('profil.foto.update')
        ->middleware('permission:guru.profile.self');

    Route::put('/profil/tanggal-lahir', [GuruProfileController::class, 'updateTanggalLahir'])
        ->name('profil.tanggal-lahir.update')
        ->middleware('permission:guru.profile.self');

    // Dokumen Guru
    Route::get('/dokumen', [DokumenController::class, 'index'])
        ->name('dokumen.index')
        ->middleware('permission:guru.documents.self');

    Route::get('/dokumen/kategori/{jenis}', [DokumenController::class, 'kategori'])
        ->where(
            'jenis',
            'modul-ajar|atp-cp|cp|atp-ap|prota-prosem|prota|prosem|kisi-kisi|naskah-soal|analisis-butir-soal'
        )
        ->name('dokumen.kategori')
        ->middleware('permission:guru.documents.self');

    Route::get('/dokumen/modul-ajar', function () {
        return redirect()->route('dokumen.kategori', [
            'jenis' => 'modul-ajar',
        ]);
    })->name('dokumen.modul-ajar')->middleware('permission:guru.documents.self');

    Route::get('/dokumen/atp', function () {
        return redirect()->route('dokumen.kategori', [
            'jenis' => 'atp-cp',
        ]);
    })->middleware('permission:guru.documents.self');

    Route::get('/dokumen/cp', function () {
        return redirect()->route('dokumen.kategori', [
            'jenis' => 'atp-cp',
        ]);
    })->middleware('permission:guru.documents.self');

    // Legacy document URL redirects to the renamed category.
    Route::get('/dokumen/ap', function () {
        return redirect()->route('dokumen.kategori', [
            'jenis' => 'atp-cp',
        ]);
    })->middleware('permission:guru.documents.self');

    Route::post('/dokumen/{jenis}', [DokumenController::class, 'store'])
        ->name('dokumen.store')
        ->middleware('permission:guru.documents.self');

    Route::get('/dokumen/{dokumen}/lihat', [DokumenController::class, 'lihat'])
        ->name('dokumen.lihat')
        ->middleware('permission:guru.documents.self');

    Route::delete('/dokumen/{dokumen}', [DokumenController::class, 'destroy'])
        ->name('dokumen.destroy')
        ->middleware('permission:guru.documents.self');

    Route::get('/dokumen/{dokumen}/unduh', [DokumenController::class, 'unduh'])
        ->name('dokumen.unduh')
        ->middleware('permission:guru.documents.self');

    // Supervisi Guru
    Route::get('/supervisi', [SupervisiController::class, 'index'])
        ->name('guru.supervisi')
        ->middleware('permission:guru.supervision.self');

    Route::get('/supervisi/{id}', [SupervisiController::class, 'show'])
        ->whereNumber('id')
        ->name('guru.supervisi.detail')
        ->middleware('permission:guru.supervision.self');

    Route::get('/supervisi/{id}/surat', [SupervisiController::class, 'lihatSurat'])
        ->whereNumber('id')
        ->name('guru.supervisi.surat')
        ->middleware('permission:guru.supervision.self');

    Route::get('/supervisi/{id}/feedback', [SupervisiController::class, 'feedback'])
        ->whereNumber('id')
        ->name('guru.supervisi.feedback')
        ->middleware('permission:guru.supervision.self');
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware('admin')
    ->group(function () {

        // Dashboard Admin
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard')
            ->middleware('permission:admin.dashboard.view');

        // Profil Admin
        Route::get('/profil', [AdminProfileController::class, 'index'])
            ->name('profil')
            ->middleware('permission:admin.profile.self');

        Route::get('/profil/edit', [AdminProfileController::class, 'edit'])
            ->name('profil.edit')
            ->middleware('permission:admin.profile.self');

        Route::get('/profil/foto', [AdminProfileController::class, 'showFoto'])
            ->name('profil.foto.show')
            ->middleware('permission:admin.profile.self');

        Route::put('/profil/foto', [AdminProfileController::class, 'updateFoto'])
            ->name('profil.foto.update')
            ->middleware('permission:admin.profile.self');

        Route::put('/profil/tanggal-lahir', [AdminProfileController::class, 'updateTanggalLahir'])
            ->name('profil.tanggal-lahir.update')
            ->middleware('permission:admin.profile.self');

        // Data Guru
        Route::get('/guru', [AdminGuruController::class, 'index'])
            ->name('guru.index')
            ->middleware('permission:admin.users.view,admin.documents.manage');

        // Aktivasi akun guru
        Route::get('/aktivasi-guru', [AdminGuruActivationController::class, 'index'])
            ->name('aktivasi-guru.index')
            ->middleware('permission:admin.users.activation');

        Route::post('/aktivasi-guru/ekspor', [AdminGuruActivationController::class, 'exportAll'])
            ->name('aktivasi-guru.export')
            ->middleware('permission:admin.users.activation');

        Route::post('/aktivasi-guru/{guru}/ekspor', [AdminGuruActivationController::class, 'exportOne'])
            ->whereNumber('guru')
            ->name('aktivasi-guru.export-one')
            ->middleware('permission:admin.users.activation');

        Route::post('/aktivasi-guru/{guru}/nonaktifkan', [AdminGuruActivationController::class, 'deactivate'])
            ->whereNumber('guru')
            ->name('aktivasi-guru.deactivate')
            ->middleware('permission:admin.users.activation');

        Route::post('/guru', [AdminGuruController::class, 'store'])
            ->name('guru.store')
            ->middleware('permission:admin.users.manage');

        Route::put('/guru/{guru}', [AdminGuruController::class, 'update'])
            ->name('guru.update')
            ->middleware('permission:admin.users.manage');

        Route::delete('/guru/{guru}', [AdminGuruController::class, 'destroy'])
            ->name('guru.destroy')
            ->middleware('permission:admin.users.manage');

        Route::get('/guru/{id}', [AdminGuruController::class, 'show'])
            ->whereNumber('id')
            ->name('guru.detail')
            ->middleware('permission:admin.users.view,admin.documents.manage');

        // Melihat PDF dokumen guru
        Route::get('/guru/dokumen/{id}/lihat', [
            AdminGuruController::class,
            'lihatDokumen',
        ])
            ->whereNumber('id')
            ->name('guru.dokumen.lihat')
            ->middleware('permission:admin.documents.manage');

        // Menyimpan komentar admin pada dokumen guru
        Route::post('/guru/dokumen/{dokumenId}/komentar', [
            AdminKomentarDokumenController::class,
            'store',
        ])
            ->whereNumber('dokumenId')
            ->name('guru.dokumen.komentar.store')
            ->middleware('permission:admin.documents.manage');

        // Halaman dan pengelolaan supervisi admin
        Route::get('/supervisi', [AdminSupervisiController::class, 'index'])
            ->name('supervisi.index')
            ->middleware('permission:admin.supervision.manage');

        Route::get('/supervisi/create', [AdminSupervisiController::class, 'create'])
            ->name('supervisi.create')
            ->middleware('permission:admin.supervision.manage');

        Route::post('/supervisi', [AdminSupervisiController::class, 'store'])
            ->name('supervisi.store')
            ->middleware('permission:admin.supervision.manage');

        Route::patch('/supervisi/{id}/status', [
            AdminSupervisiController::class,
            'updateStatus',
        ])
            ->whereNumber('id')
            ->name('supervisi.status')
            ->middleware('permission:admin.supervision.manage');

        Route::patch('/supervisi/{id}/komentar', [
            AdminSupervisiController::class,
            'updateKomentar',
        ])
            ->whereNumber('id')
            ->name('supervisi.komentar')
            ->middleware('permission:admin.supervision.manage');

        Route::patch('/supervisi/{id}/hasil', [
            AdminSupervisiController::class,
            'updateHasil',
        ])
            ->whereNumber('id')
            ->name('supervisi.hasil')
            ->middleware('permission:admin.supervision.manage');

        Route::patch('/supervisi/{id}/penilaian', [
            AdminSupervisiController::class,
            'updatePenilaian',
        ])
            ->whereNumber('id')
            ->name('supervisi.penilaian')
            ->middleware('permission:admin.supervision.manage');

        Route::get('/supervisi/{id}/feedback', [
            AdminSupervisiController::class,
            'feedback',
        ])
            ->whereNumber('id')
            ->name('supervisi.feedback')
            ->middleware('permission:admin.supervision.manage');

        Route::delete(
            '/guru/dokumen/komentar/{id}',
            [AdminKomentarDokumenController::class, 'destroy']
        )->whereNumber('id')->name('guru.dokumen.komentar.destroy')
            ->middleware('permission:admin.documents.manage');

        // Mata Pelajaran
        Route::get('/mata-pelajaran', [AdminMataPelajaranController::class, 'index'])
            ->name('mata-pelajaran.index')
            ->middleware('permission:admin.subjects.manage');

        Route::post('/mata-pelajaran', [AdminMataPelajaranController::class, 'store'])
            ->name('mata-pelajaran.store')
            ->middleware('permission:admin.subjects.manage');

        Route::put('/mata-pelajaran/{mataPelajaran}', [AdminMataPelajaranController::class, 'update'])
            ->name('mata-pelajaran.update')
            ->middleware('permission:admin.subjects.manage');

        Route::delete('/mata-pelajaran/{mataPelajaran}', [AdminMataPelajaranController::class, 'destroy'])
            ->name('mata-pelajaran.destroy')
            ->middleware('permission:admin.subjects.manage');

        // Agenda kegiatan admin
        Route::get('/agenda-kegiatan', [AdminAgendaKegiatanController::class, 'index'])
            ->name('agenda.index')
            ->middleware('permission:admin.agenda.manage');

        Route::post('/agenda-kegiatan', [AdminAgendaKegiatanController::class, 'store'])
            ->name('agenda.store')
            ->middleware('permission:admin.agenda.manage');

        Route::patch('/agenda-kegiatan/{agendaKegiatan}/status', [AdminAgendaKegiatanController::class, 'updateStatus'])
            ->name('agenda.status.update')
            ->middleware('permission:admin.agenda.manage');

        Route::delete('/agenda-kegiatan/{agendaKegiatan}', [AdminAgendaKegiatanController::class, 'destroy'])
            ->name('agenda.destroy')
            ->middleware('permission:admin.agenda.manage');

        // Hapus jadwal supervisi
        Route::delete('/supervisi/{id}', [
            AdminSupervisiController::class,
            'destroy',
        ])
            ->whereNumber('id')
            ->name('supervisi.destroy')
            ->middleware('permission:admin.supervision.manage');

        Route::get('/supervisi/{id}/detail', [
            AdminSupervisiController::class,
            'show',
        ])
            ->whereNumber('id')
            ->name('supervisi.detail')
            ->middleware('permission:admin.supervision.manage');

        Route::prefix('tata-kelola')->name('governance.')->group(function () {
            Route::get('/akun-pengelola', [AdminAccountController::class, 'index'])
                ->name('accounts.index')->middleware('permission:admin.users.manage,admin.users.view');
            Route::post('/akun-pengelola/hubungkan-guru', [AdminAccountController::class, 'linkGuru'])
                ->name('accounts.link-guru')->middleware('permission:admin.positions.manage');
            Route::delete('/akun-pengelola/{admin}', [AdminAccountController::class, 'destroy'])
                ->name('accounts.destroy')->middleware('permission:admin.users.manage');
            Route::delete('/akun-pengelola/{admin}/jabatan-kepala-sekolah', [AdminAccountController::class, 'removePrincipalPosition'])
                ->name('accounts.remove-principal-position')->middleware('permission:admin.positions.remove_principal');

            Route::get('/pengaturan-sekolah', [AdminSchoolSettingsController::class, 'show'])
                ->name('settings.show')->middleware('permission:admin.settings.manage');
            Route::put('/pengaturan-sekolah', [AdminSchoolSettingsController::class, 'update'])
                ->name('settings.update')->middleware('permission:admin.settings.manage');
            Route::delete('/pengaturan-sekolah/tahun-ajaran/{id}', [AdminSchoolSettingsController::class, 'destroyAcademicYear'])
                ->whereNumber('id')->name('settings.academic-years.destroy')->middleware('permission:admin.settings.manage');
        });
    });
