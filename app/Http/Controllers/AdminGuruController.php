<?php

namespace App\Http\Controllers;

use App\Models\Dokumen;
use App\Models\Admin;
use App\Models\Guru;
use App\Models\KomentarDokumen;
use App\Models\MataPelajaran;
use App\Notifications\GuruActivityNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminGuruController extends Controller
{
    private const DAFTAR_GOLONGAN = [
        'Tidak ada',
        'I/a – Juru Muda',
        'I/b – Juru Muda Tingkat I',
        'I/c – Juru',
        'I/d – Juru Tingkat I',
        'II/a – Pengatur Muda',
        'II/b – Pengatur Muda Tingkat I',
        'II/c – Pengatur',
        'II/d – Pengatur Tingkat I',
        'III/a – Penata Muda',
        'III/b – Penata Muda Tingkat I',
        'III/c – Penata',
        'III/d – Penata Tingkat I',
        'IV/a – Pembina',
        'IV/b – Pembina Tingkat I',
        'IV/c – Pembina Utama Muda',
        'IV/d – Pembina Utama Madya',
        'IV/e – Pembina Utama',
    ];

    /**
     * Memastikan pengguna yang mengakses adalah admin.
     */
    private function pastikanAdmin(): void
    {
        abort_unless(
            session()->has('admin_id'),
            403,
            'Akses pengelola sekolah diperlukan.'
        );
    }

    /**
     * Daftar kategori dokumen.
     */
    private function kategoriDokumen(): array
    {
        return [
            'Modul Ajar' => [
                'Modul Ajar',
            ],

            'ATP & CP' => [
                'ATP',
                'CP',
                'Alur Pembelajaran',
                'Tujuan Pembelajaran',
            ],

            'Prota' => [
                'PROTA',
                'Prota',
            ],

            'Prosem' => [
                'PROSEM',
                'Prosem',
            ],

            'Bank Soal' => [
                'Kisi-Kisi',
                'Kisi-kisi',
                'Naskah Soal',
                'Analisis Butir Soal',
            ],
        ];
    }

    /**
     * Halaman daftar guru, pencarian, filter, dan pagination.
     */
    public function index(Request $request)
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        // Daftar mata pelajaran.
        $daftarMataPelajaran = MataPelajaran::query()
            ->orderBy('nama')
            ->pluck('nama')
            ->values();
        $daftarGolongan = self::DAFTAR_GOLONGAN;

        // Query data guru.
        $query = Guru::query();

        // Pencarian berdasarkan nama guru.
        if ($request->filled('cari')) {
            $query->where(
                'nama_lengkap',
                'like',
                '%' . trim($request->cari) . '%'
            );
        }

        // Filter mata pelajaran.
        if ($request->filled('mata_pelajaran')) {
            $mapel = trim($request->input('mata_pelajaran'));

            $query->where(function ($mapelQuery) use ($mapel) {
                $mapelQuery
                    ->where('mata_pelajaran', $mapel)
                    ->orWhere('mata_pelajaran', 'like', $mapel . '; %')
                    ->orWhere('mata_pelajaran', 'like', '%; ' . $mapel . '; %')
                    ->orWhere('mata_pelajaran', 'like', '%; ' . $mapel);
            });
        }

        // Pagination 5 guru per halaman.
        $gurus = $query
            ->orderBy('nama_lengkap')
            ->paginate(5)
            ->withQueryString();

        // Ambil dokumen milik guru pada halaman aktif.
        $guruIds = $gurus->getCollection()->pluck('id');

        $dokumens = Dokumen::whereIn('guru_id', $guruIds)
            ->get()
            ->groupBy('guru_id');

        // Hitung kelengkapan dokumen setiap guru.
        foreach ($gurus as $guru) {
            $dokumenGuru = $dokumens->get(
                $guru->id,
                collect()
            );

            $kelengkapan = [];

            foreach ($this->kategoriDokumen() as $label => $jenisYangDiterima) {
                $jenisNormal = array_map(
                    fn($jenis) => mb_strtolower(trim($jenis)),
                    $jenisYangDiterima
                );

                $jumlah = $dokumenGuru
                    ->filter(function ($dokumen) use ($jenisNormal) {
                        return in_array(
                            mb_strtolower(trim($dokumen->jenis_dokumen)),
                            $jenisNormal,
                            true
                        );
                    })
                    ->count();

                $kelengkapan[$label] = [
                    'jumlah' => $jumlah,
                    'status' => $jumlah > 0,
                ];
            }

            $guru->kelengkapanDokumen = $kelengkapan;
        }

        return view('admin.guru.index', compact(
            'gurus',
            'daftarMataPelajaran',
            'daftarGolongan'
        ));
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $this->pastikanAdmin();

        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:30', 'unique:gurus,nip'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'golongan' => ['required', 'string', Rule::in(self::DAFTAR_GOLONGAN)],
            'mata_pelajaran' => [
                'required',
                'string',
                'max:100',
                Rule::when(
                    $request->input('mata_pelajaran') !== 'Tidak ada',
                    Rule::exists('mata_pelajarans', 'nama')
                ),
            ],
        ], [
            'nip.required' => 'NIP guru wajib diisi.',
            'nip.unique' => 'NIP guru sudah terdaftar.',
            'nama_lengkap.required' => 'Nama lengkap guru wajib diisi.',
            'golongan.required' => 'Golongan guru wajib diisi.',
            'golongan.in' => 'Golongan yang dipilih tidak valid.',
            'mata_pelajaran.required' => 'Mata pelajaran wajib dipilih.',
            'mata_pelajaran.exists' => 'Mata pelajaran tidak valid.',
        ]);

        $guru = Guru::create([
            'nip' => trim($validated['nip']),
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'golongan' => trim($validated['golongan']),
            'mata_pelajaran' => trim($validated['mata_pelajaran']),
            'password' => Hash::make(Str::random(48)),
            'foto' => null,
            'is_active' => false,
        ]);
        $logger->record('guru.created', $guru, null, $guru->only([
            'nip', 'nama_lengkap', 'golongan', 'mata_pelajaran', 'is_active',
        ]));

        return redirect()
            ->route('admin.guru.index')
            ->with('success', 'Data guru berhasil ditambahkan.');
    }

    public function update(Request $request, Guru $guru, ActivityLogger $logger)
    {
        $this->pastikanAdmin();

        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:30', Rule::unique('gurus', 'nip')->ignore($guru->id)],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'golongan' => ['required', 'string', 'max:50'],
            'mata_pelajaran' => ['required', 'array', 'min:1', 'max:2'],
            'mata_pelajaran.*' => [
                'required',
                'string',
                'max:100',
                'distinct',
                Rule::exists('mata_pelajarans', 'nama'),
            ],
        ], [
            'nip.required' => 'NIP guru wajib diisi.',
            'nip.unique' => 'NIP guru sudah terdaftar.',
            'nama_lengkap.required' => 'Nama lengkap guru wajib diisi.',
            'golongan.required' => 'Golongan guru wajib diisi.',
            'mata_pelajaran.required' => 'Pilih minimal satu mata pelajaran.',
            'mata_pelajaran.array' => 'Pilihan mata pelajaran tidak valid.',
            'mata_pelajaran.min' => 'Pilih minimal satu mata pelajaran.',
            'mata_pelajaran.max' => 'Guru dapat mengampu maksimal dua mata pelajaran.',
            'mata_pelajaran.*.distinct' => 'Mata pelajaran yang sama tidak dapat dipilih dua kali.',
            'mata_pelajaran.*.exists' => 'Mata pelajaran tidak valid.',
        ]);

        $mataPelajaran = implode('; ', array_map('trim', $validated['mata_pelajaran']));

        $before = $guru->only(['nip', 'nama_lengkap', 'golongan', 'mata_pelajaran', 'is_active']);
        $guru->fill([
            'nip' => trim($validated['nip']),
            'nama_lengkap' => trim($validated['nama_lengkap']),
            'golongan' => trim($validated['golongan']),
            'mata_pelajaran' => $mataPelajaran,
        ]);

        $dataBerubah = $guru->isDirty();
        $guru->save();

        if ($dataBerubah) {
            $logger->record('guru.updated', $guru, $before, $guru->only(array_keys($before)));
            $guru->notify(new GuruActivityNotification(
                'profil_diperbarui',
                'Data profil diperbarui',
                Admin::currentRoleLabel().' memperbarui informasi profil Anda.',
                'profil'
            ));
        }

        return redirect()
            ->route('admin.guru.index')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Guru $guru, ActivityLogger $logger)
    {
        $this->pastikanAdmin();

        $before = $guru->only(['nip', 'nama_lengkap', 'golongan', 'mata_pelajaran', 'is_active']);
        $logger->record('guru.deleted', $guru, $before, null, [
            'documents_count' => Dokumen::query()->where('guru_id', $guru->id)->count(),
            'supervisions_count' => \App\Models\Supervisi::query()->where('guru_id', $guru->id)->count(),
        ]);
        $guru->delete();

        return redirect()
            ->route('admin.guru.index')
            ->with('success', 'Data guru berhasil dihapus.');
    }

    /**
     * Halaman detail guru, dokumen, dan riwayat komentar.
     */
    public function show($id)
    {
        $this->pastikanAdmin();

        $guru = Guru::findOrFail($id);

        // Ambil semua dokumen milik guru.
        $semuaDokumen = Dokumen::where('guru_id', $guru->id)
            ->latest()
            ->get();

        // Kelompokkan dokumen berdasarkan kategori.
        $dokumenPerKategori = [];

        foreach ($this->kategoriDokumen() as $label => $jenisYangDiterima) {
            $jenisNormal = array_map(
                fn($jenis) => mb_strtolower(trim($jenis)),
                $jenisYangDiterima
            );

            $dokumenPerKategori[$label] = $semuaDokumen
                ->filter(function ($dokumen) use ($jenisNormal) {
                    return in_array(
                        mb_strtolower(trim($dokumen->jenis_dokumen)),
                        $jenisNormal,
                        true
                    );
                })
                ->values();
        }

        // Ambil riwayat komentar berdasarkan ID dokumen.
        $komentarPerDokumen = KomentarDokumen::whereIn(
            'dokumen_id',
            $semuaDokumen->pluck('id')
        )
            ->with('admin')
            ->latest()
            ->get()
            ->groupBy('dokumen_id');

        return view('admin.guru.detail', compact(
            'guru',
            'dokumenPerKategori',
            'komentarPerDokumen'
        ));
    }

    /**
     * Membuka PDF dokumen untuk dilihat admin.
     */
    public function lihatDokumen($id)
    {
        $this->pastikanAdmin();

        $dokumen = Dokumen::findOrFail($id);

        // Pastikan file tersedia.
        if (!Storage::disk('public')->exists($dokumen->file_path)) {
            abort(404, 'File dokumen tidak ditemukan.');
        }

        // Hanya izinkan file PDF.
        if (
            strtolower(
                pathinfo($dokumen->file_path, PATHINFO_EXTENSION)
            ) !== 'pdf'
        ) {
            abort(404, 'File bukan PDF.');
        }

        return response()->file(
            Storage::disk('public')->path($dokumen->file_path),
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' .
                    str_replace(
                        '"',
                        '',
                        basename($dokumen->nama_file)
                    ) . '"',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
