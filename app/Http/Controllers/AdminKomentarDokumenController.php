<?php

namespace App\Http\Controllers;

use App\Models\Dokumen;
use App\Models\Admin;
use App\Models\KomentarDokumen;
use App\Notifications\GuruActivityNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class AdminKomentarDokumenController extends Controller
{
    /**
     * Menyimpan komentar admin pada dokumen guru.
     */
    public function store(Request $request, $dokumenId, ActivityLogger $logger)
    {
        // Pastikan admin sudah login.
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        // Validasi komentar.
        $request->validate([
            'komentar' => ['required', 'string', 'max:5000'],
        ], [
            'komentar.required' => 'Komentar tidak boleh kosong.',
            'komentar.max' => 'Komentar maksimal 5000 karakter.',
        ]);

        // Pastikan dokumen tersedia.
        $dokumen = Dokumen::findOrFail($dokumenId);

        // Simpan komentar.
        $komentar = KomentarDokumen::create([
            'dokumen_id' => $dokumen->id,
            'admin_id' => (string) session('admin_id'),
            'komentar' => trim($request->komentar),
        ]);
        $logger->record('document.comment.created', $komentar, null, [
            'dokumen_id' => $dokumen->id,
            'komentar' => $komentar->komentar,
        ]);

        if ($dokumen->guru) {
            $jenisDokumen = trim((string) $dokumen->jenis_dokumen);
            $slugKategori = match (strtolower($jenisDokumen)) {
                'modul ajar' => 'modul-ajar',
                'atp' => 'atp',
                'cp' => 'cp',
                'alur pembelajaran', 'tujuan pembelajaran' => 'atp-cp',
                'prota' => 'prota',
                'prosem' => 'prosem',
                'kisi-kisi', 'kisi kisi' => 'kisi-kisi',
                'naskah soal' => 'naskah-soal',
                'analisis butir soal' => 'analisis-butir-soal',
                default => null,
            };

            $dokumen->guru->notify(new GuruActivityNotification(
                'dokumen_komentar',
                'Komentar baru pada dokumen',
                Admin::currentRoleLabel().' memberi komentar pada dokumen '.($jenisDokumen !== '' ? $jenisDokumen : 'dokumen').': "'.$dokumen->nama_file.'".',
                'dokumen',
                $slugKategori
            ));
        }

        return back()->with('success', 'Komentar berhasil dikirim.');
    }

    /**
     * Menghapus komentar admin.
     */
    public function destroy($id, ActivityLogger $logger)
    {
        // Pastikan admin sudah login.
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        // Cari komentar yang akan dihapus.
        $komentar = KomentarDokumen::findOrFail($id);

        // Hapus komentar.
        $before = ['dokumen_id' => $komentar->dokumen_id, 'komentar' => $komentar->komentar];
        $logger->record('document.comment.deleted', $komentar, $before, null);
        $komentar->delete();

        return back()->with('success', 'Komentar berhasil dihapus.');
    }
}
