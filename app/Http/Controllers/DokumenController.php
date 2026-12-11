<?php

namespace App\Http\Controllers;

use App\Models\Dokumen;
use App\Models\KomentarDokumen;
use App\Services\ActivityLogger;
use App\Services\FileCompressionService;
use App\Services\SchoolSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DokumenController extends Controller
{
    public function __construct(private FileCompressionService $fileCompression)
    {
    }

    /**
     * Daftar kategori dokumen.
     */
    private function jenisDokumen(): array
    {
        return [
            'Modul Ajar',
            'ATP',
            'CP',
            'PROTA',
            'PROSEM',
            'Kisi-Kisi',
            'Naskah Soal',
            'Analisis Butir Soal',
        ];
    }

    private function daftarKelas(): array
    {
        return ['7', '8', '9'];
    }

    private function mataPelajaranGuru(): array
    {
        $mataPelajaran = Auth::user()?->mata_pelajaran ?? '';

        return array_values(array_unique(array_filter(
            array_map('trim', preg_split('/[;,]/', (string) $mataPelajaran)),
            fn ($mapel) => $mapel !== '' && strcasecmp($mapel, 'Tidak ada') !== 0
        )));
    }

    private function slugJenisDokumen(string $jenis): string
    {
        $map = [
            'Modul Ajar' => 'modul-ajar',
            'ATP' => 'atp-cp',
            'CP' => 'atp-cp',
            'PROTA' => 'prota-prosem',
            'PROSEM' => 'prota-prosem',
            'Kisi-Kisi' => 'kisi-kisi',
            'Naskah Soal' => 'naskah-soal',
            'Analisis Butir Soal' => 'analisis-butir-soal',
        ];

        return $map[$jenis] ?? strtolower(str_replace(' ', '-', $jenis));
    }

    private function jenisDariSlug(string $jenis): string
    {
        $map = [
            'modul-ajar' => 'Modul Ajar',
            'atp-cp' => 'ATP',
            'atp-ap' => 'ATP', // Legacy slug.
            'atp' => 'ATP',
            'cp' => 'CP',
            'ap' => 'CP', // Legacy slug.
            'prota-prosem' => 'PROTA',
            'prota' => 'PROTA',
            'prosem' => 'PROSEM',
            'kisi-kisi' => 'Kisi-Kisi',
            'naskah-soal' => 'Naskah Soal',
            'analisis-butir-soal' => 'Analisis Butir Soal',
        ];

        return $map[$jenis] ?? abort(404, 'Jenis dokumen tidak ditemukan.');
    }

    /**
     * Menampilkan halaman dokumen guru beserta komentar admin.
     */
    public function index()
    {
        $guruId = Auth::id();

        $jenisDokumen = $this->jenisDokumen();

        $semuaDokumen = Dokumen::where('guru_id', $guruId)
            ->latest()
            ->get();

        // Ambil komentar yang hanya berkaitan dengan dokumen guru ini.
        $komentarPerDokumen = KomentarDokumen::whereIn(
            'dokumen_id',
            $semuaDokumen->pluck('id')
        )
            ->with('admin')
            ->latest()
            ->get()
            ->groupBy('dokumen_id');

        $dokumens = $semuaDokumen->groupBy('jenis_dokumen');

        return view('guru.dokumen', compact(
            'jenisDokumen',
            'dokumens',
            'komentarPerDokumen'
        ));
    }

    /**
     * Mengunggah dokumen baru tanpa menimpa dokumen lama.
     */
    public function store(Request $request, string $jenis, ActivityLogger $logger)
    {
        $selectedFiles = $request->files->get('files', []);
        $selectedFiles = is_array($selectedFiles)
            ? $selectedFiles
            : ($selectedFiles ? [$selectedFiles] : []);
        $ignoredFiles = count($selectedFiles) > 5;
        $limitAlertShown = $request->boolean('files_limit_notified');
        $request->files->set('files', array_slice($selectedFiles, 0, 5));

        $jenisLabel = match ($jenis) {
            'prota-prosem' => $request->validate([
                'jenis_program' => ['required', Rule::in(['PROTA', 'PROSEM'])],
            ], [
                'jenis_program.required' => 'Pilih jenis dokumen PROTA atau PROSEM.',
            ])['jenis_program'],
            'prota' => 'PROTA',
            'prosem' => 'PROSEM',
            default => $this->jenisDariSlug($jenis),
        };

        $isKelasRequired = !in_array(
            $jenis,
            ['prota-prosem', 'prota', 'prosem'],
            true
        );
        $isSemesterRequired = $jenisLabel !== 'PROTA';
        $mataPelajaranGuru = $this->mataPelajaranGuru();

        $validated = $request->validate([
            'files' => [
                'required',
                'array',
                'min:1',
                'max:5',
            ],
            'files.*' => [
                'required',
                'file',
                'mimes:pdf',
                'max:10240',
            ],
            'kelas' => [
                $isKelasRequired ? 'required' : 'nullable',
                'string',
                Rule::in($this->daftarKelas()),
            ],
            'mata_pelajaran' => [
                'required',
                'string',
                Rule::in($mataPelajaranGuru),
                Rule::exists('mata_pelajarans', 'nama'),
            ],
            'semester' => [
                $isSemesterRequired ? 'required' : 'nullable',
                Rule::in(['1', '2']),
            ],
            'tahun_ajaran' => [
                'required',
                'string',
                'regex:/^\d{4}\/\d{4}$/',
                Rule::in(app(SchoolSettingsService::class)->availableAcademicYears()->all()),
                function ($attribute, $value, $fail) {
                    [$tahunMulai, $tahunSelesai] = explode('/', $value);

                    if ((int) $tahunSelesai !== (int) $tahunMulai + 1) {
                        $fail('Tahun ajaran harus terdiri dari dua tahun berurutan.');
                    }
                },
            ],
        ], [
            'files.required' => 'Silakan pilih minimal satu file PDF.',
            'files.min' => 'Silakan pilih minimal satu file PDF.',
            'files.*.required' => 'Silakan pilih file PDF.',
            'files.*.file' => 'Salah satu file tidak valid.',
            'files.*.mimes' => 'Semua file harus berformat PDF.',
            'files.*.max' => 'Ukuran setiap file maksimal 10 MB.',
            'kelas.required' => 'Pilih kelas dokumen terlebih dahulu.',
            'kelas.in' => 'Kelas dokumen tidak valid.',
            'mata_pelajaran.required' =>
                'Pilih mata pelajaran dokumen terlebih dahulu.',
            'mata_pelajaran.in' =>
                'Pilih mata pelajaran yang diampu oleh akun guru ini.',
            'mata_pelajaran.exists' =>
                'Mata pelajaran dokumen tidak valid.',
            'semester.required' =>
                'Pilih semester untuk dokumen ini terlebih dahulu.',
            'tahun_ajaran.required' => 'Pilih tahun ajaran dokumen terlebih dahulu.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
            'tahun_ajaran.in' => 'Tahun ajaran yang dipilih tidak tersedia di riwayat sekolah.',
        ]);

        $filesToSave = [];

        foreach ($validated['files'] as $file) {
            $storedFile = $this->fileCompression->storePdf($file, 'dokumen');
            $path = $storedFile['path'];

            if (!$path) {
                Storage::disk('public')->delete(array_column($filesToSave, 'path'));

                return back()
                    ->withInput()
                    ->withErrors([
                        'files' => $storedFile['notice']
                            ?? 'File gagal disimpan. Silakan coba kembali.',
                    ]);
            }

            $filesToSave[] = [
                'file' => $file,
                'path' => $path,
            ];
        }

        try {
            DB::transaction(function () use ($filesToSave, $validated, $jenisLabel, $isKelasRequired, $isSemesterRequired, $logger): void {
                foreach ($filesToSave as $upload) {
                    $dokumen = Dokumen::create([
                        'guru_id' => Auth::id(),
                        'jenis_dokumen' => $jenisLabel,
                        'kelas' => $isKelasRequired
                            ? $validated['kelas']
                            : null,
                        'mata_pelajaran' => $validated['mata_pelajaran'],
                        'semester' => $isSemesterRequired
                            ? $validated['semester']
                            : null,
                        'tahun_ajaran' => $validated['tahun_ajaran'],
                        'nama_file' => $upload['file']->getClientOriginalName(),
                        'file_path' => $upload['path'],
                    ]);

                    $logger->record('guru.document.uploaded', $dokumen, null, [
                        'jenis_dokumen' => $dokumen->jenis_dokumen,
                        'kelas' => $dokumen->kelas,
                        'mata_pelajaran' => $dokumen->mata_pelajaran,
                        'semester' => $dokumen->semester,
                        'tahun_ajaran' => $dokumen->tahun_ajaran,
                        'nama_file' => $dokumen->nama_file,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete(array_column($filesToSave, 'path'));

            report($e);

            return back()
                ->withInput()
                ->withErrors([
                    'files' => 'Dokumen gagal disimpan ke database. Silakan coba kembali.',
                ]);
        }

        $redirect = redirect()
            ->route('dokumen.kategori', ['jenis' => $jenis])
            ->with('success', count($filesToSave).' file '.$jenisLabel.' berhasil diunggah.');

        if ($ignoredFiles && !$limitAlertShown) {
            $redirect->with('warning', 'Maksimal 5 file yang dapat diunggah. Lima file pertama diproses; file berikutnya diabaikan.');
        }

        return $redirect;
    }

    /**
     * Melihat dokumen PDF.
     */
    public function lihat(Dokumen $dokumen)
    {
        $this->otorisasiDokumen($dokumen);

        if (!Storage::disk('public')->exists($dokumen->file_path)) {
            abort(404, 'File dokumen tidak ditemukan.');
        }

        return response()->file(
            Storage::disk('public')->path($dokumen->file_path)
        );
    }

    /**
     * Mengunduh dokumen.
     */
    public function unduh(Dokumen $dokumen)
    {
        $this->otorisasiDokumen($dokumen);

        if (!Storage::disk('public')->exists($dokumen->file_path)) {
            abort(404, 'File dokumen tidak ditemukan.');
        }

        return Storage::disk('public')->download(
            $dokumen->file_path,
            $dokumen->nama_file
        );
    }

    /**
     * Menghapus dokumen.
     */
    public function destroy(Dokumen $dokumen, ActivityLogger $logger)
    {
        $this->otorisasiDokumen($dokumen);

        $before = $dokumen->only([
            'jenis_dokumen', 'kelas', 'mata_pelajaran', 'semester', 'tahun_ajaran', 'nama_file',
        ]);

        $filePath = $dokumen->file_path;
        $jenis = $dokumen->jenis_dokumen;
        $redirectType = $this->slugJenisDokumen($jenis);

        DB::transaction(function () use ($dokumen, $before, $logger): void {
            $logger->record('guru.document.deleted', $dokumen, $before, null);
            $dokumen->delete();
        });

        if (Storage::disk('public')->exists($filePath)) {
            Storage::disk('public')->delete($filePath);
        }

        return redirect()
            ->route('dokumen.kategori', ['jenis' => $redirectType])
            ->with('success', $jenis . ' berhasil dihapus.');
    }

    /**
     * Memastikan dokumen milik guru yang sedang login.
     */
    private function otorisasiDokumen(Dokumen $dokumen): void
    {
        abort_unless(
            (int) $dokumen->guru_id === (int) Auth::id(),
            403
        );
    }

    /**
     * Menampilkan dokumen berdasarkan kategori beserta komentarnya.
     */
    public function kategori(string $jenis)
    {
        $jenis = match ($jenis) {
            'atp-ap' => 'atp-cp',
            'ap' => 'cp',
            default => $jenis,
        };

        $map = [
            'modul-ajar' => ['Modul Ajar'],
            'atp-cp' => ['ATP', 'CP', 'Alur Pembelajaran', 'Tujuan Pembelajaran'],
            'atp' => ['ATP'],
            'cp' => ['CP'],
            'prota-prosem' => ['PROTA', 'PROSEM'],
            'prota' => ['PROTA'],
            'prosem' => ['PROSEM'],
            'kisi-kisi' => ['Kisi-Kisi'],
            'naskah-soal' => ['Naskah Soal'],
            'analisis-butir-soal' => ['Analisis Butir Soal'],
        ];

        abort_unless(
            isset($map[$jenis]),
            404,
            'Kategori dokumen tidak ditemukan.'
        );

        $label = match ($jenis) {
            'modul-ajar' => 'Modul Ajar',
            'atp-cp' => 'ATP & CP',
            'atp' => 'ATP',
            'cp' => 'CP',
            'prota-prosem' => 'PROTA & PROSEM',
            'prota' => 'PROTA',
            'prosem' => 'PROSEM',
            'kisi-kisi' => 'Kisi-Kisi',
            'naskah-soal' => 'Naskah Soal',
            'analisis-butir-soal' => 'Analisis Butir Soal',
        };

        $isProgramDokumen = in_array($jenis, ['prota-prosem', 'prota', 'prosem'], true);
        $programDocuments = [];

        if ($isProgramDokumen) {
            foreach ($map[$jenis] as $programType) {
                $programQuery = Dokumen::where('guru_id', Auth::id())
                    ->where('jenis_dokumen', $programType);

                if (request()->filled('mata_pelajaran')) {
                    $programQuery->where('mata_pelajaran', request('mata_pelajaran'));
                }

                // PROTA tidak lagi bergantung pada semester; filter semester berlaku untuk PROSEM.
                if ($programType === 'PROSEM' && request()->filled('semester')) {
                    $programQuery->where('semester', request('semester'));
                }

                if (request()->filled('tahun_ajaran')) {
                    $programQuery->where('tahun_ajaran', request('tahun_ajaran'));
                }

                $pageName = $programType === 'PROTA' ? 'prota_page' : 'prosem_page';
                $programDocuments[$programType] = $programQuery
                    ->latest()
                    ->paginate(5, ['*'], $pageName)
                    ->withQueryString();
            }

            $totalDokumen = array_sum(array_map(
                fn ($paginator) => $paginator->total(),
                $programDocuments
            ));

            $dokumenIds = collect($programDocuments)
                ->flatMap(fn ($paginator) => $paginator->getCollection()->pluck('id'));
            $dokumens = null;
        } else {
            $query = Dokumen::where('guru_id', Auth::id())
                ->whereIn('jenis_dokumen', $map[$jenis]);

            if (request()->filled('mata_pelajaran')) {
                $query->where('mata_pelajaran', request('mata_pelajaran'));
            }

            if (request()->filled('semester')) {
                $query->where('semester', request('semester'));
            }

            if (request()->filled('tahun_ajaran')) {
                $query->where('tahun_ajaran', request('tahun_ajaran'));
            }

            $dokumens = $query
                ->latest()
                ->paginate(5)
                ->withQueryString();
            $totalDokumen = $dokumens->total();
            $dokumenIds = $dokumens->getCollection()->pluck('id');
        }

        $tahunAjaranAktif = $this->tahunAjaranAktif();
        $kelasList = $this->daftarKelas();
        $mataPelajaranList = $this->mataPelajaranGuru();
        $mataPelajaranDefault = count($mataPelajaranList) === 1
            ? $mataPelajaranList[0]
            : '';
        $tahunAjaranOptions = app(SchoolSettingsService::class)->availableAcademicYears();

        // Komentar hanya diambil untuk dokumen pada kategori yang sedang dibuka.
        $komentarPerDokumen = KomentarDokumen::whereIn(
            'dokumen_id',
            $dokumenIds
        )
            ->with('admin')
            ->latest()
            ->get()
            ->groupBy('dokumen_id');

        return view('guru.dokumen-kategori', compact(
            'dokumens',
            'programDocuments',
            'isProgramDokumen',
            'totalDokumen',
            'label',
            'jenis',
            'komentarPerDokumen',
            'kelasList',
            'mataPelajaranList',
            'mataPelajaranDefault',
            'tahunAjaranOptions',
            'tahunAjaranAktif'
        ));
    }

    private function tahunAjaranAktif(): string
    {
        return app(SchoolSettingsService::class)->activePeriod()['academic_year'];
    }
}
