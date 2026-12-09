<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use Illuminate\Http\RedirectResponse;

class GuruNotificationController extends Controller
{
    public function open(string $notification): RedirectResponse
    {
        $guru = $this->currentGuru();
        $item = $guru->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        $target = data_get($item->data, 'target');

        if ($target === 'supervisi') {
            return redirect()->route('guru.supervisi');
        }

        if ($target === 'dokumen') {
            $kategori = data_get($item->data, 'target_id');
            $kategoriYangDiizinkan = [
                'modul-ajar', 'atp-cp', 'atp', 'cp', 'prota-prosem', 'prota', 'prosem',
                'kisi-kisi', 'naskah-soal', 'analisis-butir-soal',
            ];

            if (in_array($kategori, $kategoriYangDiizinkan, true)) {
                return redirect()->route('dokumen.kategori', ['jenis' => $kategori]);
            }

            return redirect()->route('dokumen.index');
        }

        if ($target === 'agenda') {
            return back();
        }

        return redirect()->route(match ($target) {
            'profil' => 'profil',
            default => 'dashboard',
        });
    }

    public function markAllRead(): RedirectResponse
    {
        $this->currentGuru()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return back();
    }

    private function currentGuru(): Guru
    {
        $guru = auth()->user();

        abort_unless($guru instanceof Guru, 403, 'Akun guru tidak ditemukan.');

        return $guru;
    }
}
