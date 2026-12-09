<?php

use App\Http\Controllers\AdminAgendaKegiatanController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminGuruActivationController;
use App\Http\Controllers\AdminGuruController;
use App\Http\Controllers\AdminKomentarDokumenController;
use App\Http\Controllers\AdminMataPelajaranController;
use App\Http\Controllers\AdminProfileController;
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
    ->middleware('teacher')
    ->name('dashboard');

Route::middleware('teacher')->group(function () {

    Route::get('/notifikasi/{notification}', [GuruNotificationController::class, 'open'])
        ->whereUuid('notification')
        ->name('notifikasi.open');

    Route::post('/notifikasi/baca-semua', [GuruNotificationController::class, 'markAllRead'])
        ->name('notifikasi.read-all');

    // Profil Guru
    Route::get('/profil', [GuruProfileController::class, 'index'])
        ->name('profil');

    Route::get('/profil/edit', [GuruProfileController::class, 'edit'])
        ->name('profil.edit');

    Route::get('/profil/foto', [GuruProfileController::class, 'showFoto'])
        ->name('profil.foto.show');

    Route::put('/profil/foto', [GuruProfileController::class, 'updateFoto'])
        ->name('profil.foto.update');

    Route::put('/profil/tanggal-lahir', [GuruProfileController::class, 'updateTanggalLahir'])
        ->name('profil.tanggal-lahir.update');

    // Dokumen Guru
    Route::get('/dokumen', [DokumenController::class, 'index'])
        ->name('dokumen.index');

    Route::get('/dokumen/kategori/{jenis}', [DokumenController::class, 'kategori'])
        ->where(
            'jenis',
            'modul-ajar|atp-cp|cp|atp-ap|prota-prosem|prota|prosem|kisi-kisi|naskah-soal|analisis-butir-soal'
        )
        ->name('dokumen.kategori');

    Route::get('/dokumen/modul-ajar', function () {
        return redirect()->route('dokumen.kategori', [
            'jenis' => 'modul-ajar',
        ]);
    })->name('dokumen.modul-ajar');

    Route::get('/dokumen/atp', function () {
        return redirect()->route('dokumen.kategori', [
            'jenis' => 'atp-cp',
        ]);
    });

    Route::get('/dokumen/cp', function () {
        return redirect()->route('dokumen.kategori', [
            'jenis' => 'atp-cp',
        ]);
    });

    // Legacy document URL redirects to the renamed category.
    Route::get('/dokumen/ap', function () {
        return redirect()->route('dokumen.kategori', [
            'jenis' => 'atp-cp',
        ]);
    });

    Route::post('/dokumen/{jenis}', [DokumenController::class, 'store'])
        ->name('dokumen.store');

    Route::get('/dokumen/{dokumen}/lihat', [DokumenController::class, 'lihat'])
        ->name('dokumen.lihat');

    Route::delete('/dokumen/{dokumen}', [DokumenController::class, 'destroy'])
        ->name('dokumen.destroy');

    Route::get('/dokumen/{dokumen}/unduh', [DokumenController::class, 'unduh'])
        ->name('dokumen.unduh');

    // Supervisi Guru
    Route::get('/supervisi', [SupervisiController::class, 'index'])
        ->name('guru.supervisi');

    Route::get('/supervisi/{id}', [SupervisiController::class, 'show'])
        ->whereNumber('id')
        ->name('guru.supervisi.detail');

    Route::get('/supervisi/{id}/surat', [SupervisiController::class, 'lihatSurat'])
        ->whereNumber('id')
        ->name('guru.supervisi.surat');

    Route::get('/supervisi/{id}/feedback', [SupervisiController::class, 'feedback'])
        ->whereNumber('id')
        ->name('guru.supervisi.feedback');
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
            ->name('dashboard');

        // Profil Admin
        Route::get('/profil', [AdminProfileController::class, 'index'])
            ->name('profil');

        Route::get('/profil/edit', [AdminProfileController::class, 'edit'])
            ->name('profil.edit');

        Route::get('/profil/foto', [AdminProfileController::class, 'showFoto'])
            ->name('profil.foto.show');

        Route::put('/profil/foto', [AdminProfileController::class, 'updateFoto'])
            ->name('profil.foto.update');

        Route::put('/profil/tanggal-lahir', [AdminProfileController::class, 'updateTanggalLahir'])
            ->name('profil.tanggal-lahir.update');

        // Data Guru
        Route::get('/guru', [AdminGuruController::class, 'index'])
            ->name('guru.index');

        // Aktivasi akun guru
        Route::get('/aktivasi-guru', [AdminGuruActivationController::class, 'index'])
            ->name('aktivasi-guru.index');

        Route::post('/aktivasi-guru/ekspor', [AdminGuruActivationController::class, 'exportAll'])
            ->name('aktivasi-guru.export');

        Route::post('/aktivasi-guru/{guru}/ekspor', [AdminGuruActivationController::class, 'exportOne'])
            ->whereNumber('guru')
            ->name('aktivasi-guru.export-one');

        Route::post('/aktivasi-guru/{guru}/nonaktifkan', [AdminGuruActivationController::class, 'deactivate'])
            ->whereNumber('guru')
            ->name('aktivasi-guru.deactivate');

        Route::post('/guru', [AdminGuruController::class, 'store'])
            ->name('guru.store');

        Route::put('/guru/{guru}', [AdminGuruController::class, 'update'])
            ->name('guru.update');

        Route::delete('/guru/{guru}', [AdminGuruController::class, 'destroy'])
            ->name('guru.destroy');

        Route::get('/guru/{id}', [AdminGuruController::class, 'show'])
            ->whereNumber('id')
            ->name('guru.detail');

        // Melihat PDF dokumen guru
        Route::get('/guru/dokumen/{id}/lihat', [
            AdminGuruController::class,
            'lihatDokumen',
        ])
            ->whereNumber('id')
            ->name('guru.dokumen.lihat');

        // Menyimpan komentar admin pada dokumen guru
        Route::post('/guru/dokumen/{dokumenId}/komentar', [
            AdminKomentarDokumenController::class,
            'store',
        ])
            ->whereNumber('dokumenId')
            ->name('guru.dokumen.komentar.store');

        // Halaman dan pengelolaan supervisi admin
        Route::get('/supervisi', [AdminSupervisiController::class, 'index'])
            ->name('supervisi.index');

        Route::get('/supervisi/create', [AdminSupervisiController::class, 'create'])
            ->name('supervisi.create');

        Route::post('/supervisi', [AdminSupervisiController::class, 'store'])
            ->name('supervisi.store');

        Route::patch('/supervisi/{id}/status', [
            AdminSupervisiController::class,
            'updateStatus',
        ])
            ->whereNumber('id')
            ->name('supervisi.status');

        Route::patch('/supervisi/{id}/komentar', [
            AdminSupervisiController::class,
            'updateKomentar',
        ])
            ->whereNumber('id')
            ->name('supervisi.komentar');

        Route::patch('/supervisi/{id}/hasil', [
            AdminSupervisiController::class,
            'updateHasil',
        ])
            ->whereNumber('id')
            ->name('supervisi.hasil');

        Route::patch('/supervisi/{id}/penilaian', [
            AdminSupervisiController::class,
            'updatePenilaian',
        ])
            ->whereNumber('id')
            ->name('supervisi.penilaian');

        Route::get('/supervisi/{id}/feedback', [
            AdminSupervisiController::class,
            'feedback',
        ])
            ->whereNumber('id')
            ->name('supervisi.feedback');

        Route::delete(
            '/guru/dokumen/komentar/{id}',
            [AdminKomentarDokumenController::class, 'destroy']
        )->whereNumber('id')->name('guru.dokumen.komentar.destroy');

        // Mata Pelajaran
        Route::get('/mata-pelajaran', [AdminMataPelajaranController::class, 'index'])
            ->name('mata-pelajaran.index');

        Route::post('/mata-pelajaran', [AdminMataPelajaranController::class, 'store'])
            ->name('mata-pelajaran.store');

        Route::put('/mata-pelajaran/{mataPelajaran}', [AdminMataPelajaranController::class, 'update'])
            ->name('mata-pelajaran.update');

        Route::delete('/mata-pelajaran/{mataPelajaran}', [AdminMataPelajaranController::class, 'destroy'])
            ->name('mata-pelajaran.destroy');

        // Agenda kegiatan admin
        Route::get('/agenda-kegiatan', [AdminAgendaKegiatanController::class, 'index'])
            ->name('agenda.index');

        Route::post('/agenda-kegiatan', [AdminAgendaKegiatanController::class, 'store'])
            ->name('agenda.store');

        Route::put('/agenda-kegiatan/{agendaKegiatan}', [AdminAgendaKegiatanController::class, 'update'])
            ->name('agenda.update');

        Route::delete('/agenda-kegiatan/{agendaKegiatan}', [AdminAgendaKegiatanController::class, 'destroy'])
            ->name('agenda.destroy');

        // Hapus jadwal supervisi
        Route::delete('/supervisi/{id}', [
            AdminSupervisiController::class,
            'destroy',
        ])
            ->whereNumber('id')
            ->name('supervisi.destroy');

        Route::get('/supervisi/{id}/detail', [
            AdminSupervisiController::class,
            'show',
        ])
            ->whereNumber('id')
            ->name('supervisi.detail');
    });
