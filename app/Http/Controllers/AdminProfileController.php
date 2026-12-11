<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Services\FileCompressionService;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminProfileController extends Controller
{
    public function index()
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        $admin = Admin::findOrFail(session('admin_id'));
        $guruProfile = $admin->resolvedGuru();

        return view('admin.profil', compact('admin', 'guruProfile'));
    }

    public function edit()
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        $admin = Admin::findOrFail(session('admin_id'));
        $guruProfile = $admin->resolvedGuru();

        return view('admin.profil-edit', compact('admin', 'guruProfile'));
    }

    public function showFoto()
    {
        abort_unless(session()->has('admin_id'), 403, 'Akses pengelola sekolah diperlukan.');

        $admin = Admin::findOrFail(session('admin_id'));

        abort_unless(
            $admin->foto && Storage::disk('public')->exists($admin->foto),
            404,
            'Foto profil tidak ditemukan.'
        );

        return Storage::disk('public')->response($admin->foto, null, [
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ], 'inline');
    }

    public function updateFoto(Request $request, FileCompressionService $fileCompression, ActivityLogger $logger)
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480'],
        ], [
            'foto.required' => 'Silakan pilih foto terlebih dahulu.',
            'foto.image' => 'File yang dipilih harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 20 MB.',
        ]);

        $admin = Admin::findOrFail(session('admin_id'));

        try {
            $storedFile = $fileCompression->store($request->file('foto'), 'profil/admin');
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'foto' => 'Foto gagal disimpan. Silakan coba kembali.',
            ]);
        }

        $path = $storedFile['path'];

        if (!$path) {
            return back()->withErrors([
                'foto' => 'Foto gagal disimpan. Silakan coba kembali.',
            ]);
        }

        $fotoLama = $admin->foto;
        $guru = $admin->resolvedGuru();
        $fotoGuruLama = $guru?->foto;

        try {
            DB::transaction(function () use ($admin, $guru, $path, $fotoLama, $logger): void {
                $admin->foto = $path;
                $admin->save();

                if ($guru) {
                    $guru->foto = $path;
                    $guru->save();
                }

                $logger->record('admin.profile.photo.updated', $admin, ['foto' => $fotoLama], ['foto' => $path]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            report($exception);

            return back()->withErrors([
                'foto' => 'Foto gagal disimpan ke database. Silakan coba kembali.',
            ]);
        }

        session()->put('admin_foto', $path);

        foreach (array_unique(array_filter([$fotoLama, $fotoGuruLama])) as $oldPhoto) {
            if ($oldPhoto !== $path && Storage::disk('public')->exists($oldPhoto)) {
                Storage::disk('public')->delete($oldPhoto);
            }
        }

        return redirect()
            ->route('admin.profil')
            ->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function updateTanggalLahir(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate([
            'tanggal_lahir' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $admin = Admin::findOrFail(session('admin_id'));
        $guru = $admin->resolvedGuru();
        $tanggalLahir = $data['tanggal_lahir'] ?? null;
        $tanggalLahirLama = $admin->tanggal_lahir?->format('Y-m-d');

        DB::transaction(function () use ($admin, $guru, $tanggalLahir, $logger, $tanggalLahirLama) {
            $admin->tanggal_lahir = $tanggalLahir;
            $admin->save();

            if ($guru) {
                $guru->tanggal_lahir = $tanggalLahir;
                $guru->save();
            }

            $logger->record('admin.profile.birth_date.updated', $admin, [
                'tanggal_lahir' => $tanggalLahirLama,
            ], ['tanggal_lahir' => $tanggalLahir]);
        });

        return redirect()
            ->route('admin.profil')
            ->with('success', 'Tanggal lahir berhasil diperbarui.');
    }
}
