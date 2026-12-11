<?php

namespace App\Http\Controllers;

use App\Models\MataPelajaran;
use App\Models\Admin;
use App\Models\Guru;
use App\Models\Supervisi;
use App\Notifications\GuruActivityNotification;
use App\Services\FileCompressionService;
use App\Services\AccessControlService;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class AdminSupervisiController extends Controller
{
    public function __construct(private FileCompressionService $fileCompression)
    {
    }

    private function pastikanAdmin()
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        return null;
    }

    private function guruYangDapatDisupervisi(?Admin $admin): \Illuminate\Support\Collection
    {
        if (! $admin) {
            return collect();
        }

        $query = DB::table('gurus')->select('id', 'nama_lengkap', 'mata_pelajaran');

        if (! app(AccessControlService::class)->allows('admin.supervision.manage')) {
            return collect();
        }

        $guruAdminId = $admin->resolvedGuru()?->id;

        if ($guruAdminId) {
            $query->where('id', '<>', $guruAdminId);
        }

        return $query->orderBy('nama_lengkap')->get();
    }

    private function pastikanBukanGuruYangDisupervisi(object $supervisi): void
    {
        $admin = Admin::find(session('admin_id'));
        $guruAdminId = $admin?->resolvedGuru()?->id;

        abort_unless(
            $guruAdminId === null || (int) $supervisi->guru_id !== (int) $guruAdminId,
            403,
            'Pengelola supervisi tidak dapat mengubah feedback supervisi dirinya sendiri.'
        );
    }

    public function create()
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        $admin = Admin::find(session('admin_id'));
        $guru = $this->guruYangDapatDisupervisi($admin);

        $mataPelajaran = MataPelajaran::query()
            ->orderBy('nama')
            ->pluck('nama')
            ->all();

        return view('admin.supervisi.create', compact('guru', 'mataPelajaran'));
    }

    public function index(Request $request)
    {
        if ($redirect = $this->pastikanAdmin()) {
            return $redirect;
        }

        $filters = $request->validate([
            'cari' => ['nullable', 'string', 'max:150'],
            'mata_pelajaran' => ['nullable', 'string', 'max:255'],
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $statistik = [
            'terjadwal' => DB::table('supervisis')
                ->where('status', 'terjadwal')->count(),
            'selesai' => DB::table('supervisis')
                ->where('status', 'selesai')->count(),
            'dibatalkan' => DB::table('supervisis')
                ->where('status', 'dibatalkan')->count(),
        ];

        $guru = DB::table('gurus')
            ->select('id', 'nama_lengkap', 'mata_pelajaran')
            ->orderBy('nama_lengkap')
            ->get();

        $daftarMataPelajaran = MataPelajaran::query()
            ->orderBy('nama')
            ->pluck('nama');

        $jadwalQuery = DB::table('supervisis')
            ->leftJoin('gurus', 'supervisis.guru_id', '=', 'gurus.id')
            ->select(
                'supervisis.*',
                'gurus.nama_lengkap'
            );

        if (!empty($filters['cari'])) {
            $jadwalQuery->where(
                'gurus.nama_lengkap',
                'like',
                '%' . trim($filters['cari']) . '%'
            );
        }

        if (!empty($filters['mata_pelajaran'])) {
            $jadwalQuery->where('supervisis.mata_pelajaran', $filters['mata_pelajaran']);
        }

        if (!empty($filters['tanggal_mulai'])) {
            $jadwalQuery->whereDate('supervisis.tanggal', '>=', $filters['tanggal_mulai']);
        }

        if (!empty($filters['tanggal_akhir'])) {
            $jadwalQuery->whereDate('supervisis.tanggal', '<=', $filters['tanggal_akhir']);
        }

        $jadwal = $jadwalQuery
            ->orderByDesc('supervisis.tanggal')
            ->orderByDesc('supervisis.jam')
            ->paginate(5)
            ->withQueryString();

        return view('admin.supervisi.index', compact(
            'statistik',
            'guru',
            'daftarMataPelajaran',
            'jadwal'
        ));
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        $admin = Admin::find(session('admin_id'));
        $guruYangDapatDisupervisi = $this->guruYangDapatDisupervisi($admin);
        $guruYangDapatDisupervisiIds = $guruYangDapatDisupervisi
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $data = $request->validate([
            'guru_id' => [
                'required',
                'integer',
                'exists:gurus,id',
                Rule::in($guruYangDapatDisupervisiIds),
            ],
            'nama_supervisor' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'jam' => ['required', 'date_format:H:i'],
            'mata_pelajaran' => ['required', 'string', 'max:255'],
            'semester' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string'],
            'surat_pemberitahuan' => [
                'required',
                'file',
                'mimes:pdf',
                'max:51200',
            ],
        ], [
            'guru_id.in' => 'Guru yang dipilih tidak dapat dijadwalkan untuk supervisi oleh jabatan Anda.',
            'surat_pemberitahuan.required' => 'Wajib unggah surat pemberitahuan dalam format PDF.',
            'surat_pemberitahuan.file' => 'File surat pemberitahuan tidak valid.',
            'surat_pemberitahuan.mimes' => 'Format surat pemberitahuan harus PDF.',
            'surat_pemberitahuan.max' => 'Ukuran surat pemberitahuan maksimal 50 MB.',
        ]);

        unset($data['surat_pemberitahuan']);

        $guru = DB::table('gurus')->where('id', $request->guru_id)->first();
        $allowedMapels = [];

        if ($guru && !empty($guru->mata_pelajaran)) {
            $allowedMapels = array_values(array_filter(array_map('trim', preg_split('/[;,]/', (string) $guru->mata_pelajaran))));
        }

        if ($guru && !empty($allowedMapels) && !in_array($data['mata_pelajaran'], $allowedMapels, true)) {
            return back()
                ->withInput()
                ->withErrors([
                    'mata_pelajaran' => 'Mata pelajaran yang dipilih tidak sesuai dengan mata pelajaran yang diampu guru tersebut.',
                ]);
        }

        if ($guru && empty($allowedMapels)) {
            return back()
                ->withInput()
                ->withErrors([
                    'guru_id' => 'Guru yang dipilih belum memiliki mata pelajaran yang valid.',
                ]);
        }

        $suratFile = $request->file('surat_pemberitahuan');
        $storedFile = $this->fileCompression->store($suratFile, 'supervisi');
        $suratPath = $storedFile['path'];

        if (!$suratPath) {
            return back()
                ->withInput()
                ->withErrors([
                    'surat_pemberitahuan' => 'Surat pemberitahuan gagal disimpan. Silakan coba kembali.',
                ]);
        }

        $data['surat_pemberitahuan_path'] = $suratPath;
        $data['nama_surat_pemberitahuan'] = $suratFile->getClientOriginalName();
        $data['status'] = 'terjadwal';
        $data['created_at'] = now();
        $data['updated_at'] = now();

        try {
            $supervisiId = DB::table('supervisis')->insertGetId($data);
        } catch (\Throwable $e) {
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($suratPath)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($suratPath);
            }

            report($e);

            return back()
                ->withInput()
                ->withErrors([
                    'surat_pemberitahuan' => 'Jadwal supervisi gagal disimpan. Silakan coba kembali.',
                ]);
        }

        $supervisiRecord = Supervisi::findOrFail($supervisiId);
        $logger->record('supervision.created', $supervisiRecord, null, $supervisiRecord->only([
            'guru_id', 'tanggal', 'jam', 'mata_pelajaran', 'semester', 'status',
        ]));

        Guru::find($data['guru_id'])?->notify(new GuruActivityNotification(
            'supervisi_jadwal',
            'Jadwal supervisi baru',
            'Jadwal supervisi baru telah ditambahkan.',
            'supervisi'
        ));

        $message = 'Jadwal supervisi berhasil ditambahkan.';

        if ($storedFile['notice']) {
            $message .= ' ' . $storedFile['notice'];
        }

        return redirect()
            ->route('admin.supervisi.index')
            ->with('success', $message);
    }

    public function updateStatus(Request $request, $id, ActivityLogger $logger)
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'terjadwal',
                    'selesai',
                    'dibatalkan',
                ]),
            ],
        ]);

        $supervisi = DB::table('supervisis')->where('id', $id)->first();

        if (!$supervisi) {
            abort(404);
        }

        DB::table('supervisis')
            ->where('id', $id)
            ->update([
                'status' => $data['status'],
                'updated_at' => now(),
            ]);

        if ($supervisi->status !== $data['status']) {
            $logger->record('supervision.status.updated', Supervisi::findOrFail($id),
                ['status' => $supervisi->status], ['status' => $data['status']]);
        }

        if ($supervisi->status !== $data['status'] && $supervisi->guru_id) {
            $statusLabel = [
                'terjadwal' => 'terjadwal',
                'selesai' => 'selesai',
                'dibatalkan' => 'dibatalkan',
            ][$data['status']];

            Guru::find($supervisi->guru_id)?->notify(new GuruActivityNotification(
                'supervisi_status',
                'Status supervisi diperbarui',
                'Status supervisi '.($supervisi->mata_pelajaran ?: '').' berubah menjadi '.$statusLabel.'.',
                'supervisi'
            ));
        }

        return redirect()
            ->route('admin.supervisi.index')
            ->with('success', 'Status supervisi berhasil diperbarui.');
    }

    public function updateKomentar(Request $request, $id, ActivityLogger $logger)
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'komentar_admin' => ['nullable', 'string', 'max:10000'],
        ]);

        $supervisi = DB::table('supervisis')->where('id', $id)->first();

        if (!$supervisi) {
            abort(404);
        }

        $this->pastikanBukanGuruYangDisupervisi($supervisi);

        DB::table('supervisis')
            ->where('id', $id)
            ->update([
                'komentar_admin' => $data['komentar_admin'],
                'updated_at' => now(),
            ]);

        if (trim((string) ($supervisi->komentar_admin ?? '')) !== trim((string) ($data['komentar_admin'] ?? ''))) {
            $logger->record('supervision.comment.updated', Supervisi::findOrFail($id),
                ['komentar_admin' => $supervisi->komentar_admin], ['komentar_admin' => $data['komentar_admin'] ?? null]);
        }

        $komentarBaru = trim((string) ($data['komentar_admin'] ?? ''));
        if ($supervisi->guru_id && $komentarBaru !== '' && $komentarBaru !== trim((string) ($supervisi->komentar_admin ?? ''))) {
            Guru::find($supervisi->guru_id)?->notify(new GuruActivityNotification(
                'supervisi_komentar',
                'Komentar supervisi baru',
                Admin::currentRoleLabel().' memberi komentar pada supervisi '.($supervisi->mata_pelajaran ?: '').'.',
                'supervisi'
            ));
        }

        return redirect()
            ->route('admin.supervisi.index')
            ->with('success', 'Komentar berhasil disimpan.');
    }

    public function updateHasil(Request $request, $id, ActivityLogger $logger)
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'tindak_lanjut' => ['nullable', 'string', 'max:10000'],
        ]);

        $supervisi = DB::table('supervisis')->where('id', $id)->first();

        if (!$supervisi) {
            abort(404);
        }

        $this->pastikanBukanGuruYangDisupervisi($supervisi);

        DB::table('supervisis')
            ->where('id', $id)
            ->update([
                'tindak_lanjut' => $data['tindak_lanjut'],
                'updated_at' => now(),
            ]);

        if (trim((string) ($supervisi->tindak_lanjut ?? '')) !== trim((string) ($data['tindak_lanjut'] ?? ''))) {
            $logger->record('supervision.follow_up.updated', Supervisi::findOrFail($id),
                ['tindak_lanjut' => $supervisi->tindak_lanjut], ['tindak_lanjut' => $data['tindak_lanjut'] ?? null]);
        }

        $tindakLanjutBaru = trim((string) ($data['tindak_lanjut'] ?? ''));
        if ($supervisi->guru_id && $tindakLanjutBaru !== '' && $tindakLanjutBaru !== trim((string) ($supervisi->tindak_lanjut ?? ''))) {
            Guru::find($supervisi->guru_id)?->notify(new GuruActivityNotification(
                'supervisi_tindak_lanjut',
                'Tindak lanjut supervisi diperbarui',
                Admin::currentRoleLabel().' memperbarui catatan tindak lanjut supervisi '.($supervisi->mata_pelajaran ?: '').'.',
                'supervisi'
            ));
        }

        return redirect()
            ->route('admin.supervisi.index')
            ->with('success', 'Catatan tindak lanjut berhasil disimpan.');
    }

    public function updatePenilaian(Request $request, $id, ActivityLogger $logger)
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        $supervisi = DB::table('supervisis')->where('id', $id)->first();

        if (!$supervisi) {
            abort(404);
        }

        $this->pastikanBukanGuruYangDisupervisi($supervisi);

        $rules = [
            'tindak_lanjut' => ['nullable', 'string', 'max:10000'],
            'feedback_admin' => ['nullable', 'string', 'max:10000'],
            'skor' => [
                'nullable',
                'integer',
                Rule::in(range(0, 100)),
            ],
        ];

        $data = $request->validate($rules, [
            'skor.in' => 'Nilai supervisi harus berada pada rentang 0–100.',
            'skor.integer' => 'Nilai supervisi harus berupa bilangan bulat.',
        ]);

        $skorDiubah = isset($data['skor']);
        $skorBaru = $skorDiubah ? $data['skor'] : $supervisi->skor;
        $feedbackBaru = array_key_exists('feedback_admin', $data)
            ? $data['feedback_admin']
            : $supervisi->feedback_admin;
        $tindakLanjutBaru = array_key_exists('tindak_lanjut', $data)
            ? $data['tindak_lanjut']
            : $supervisi->tindak_lanjut;

        $predikat = $skorDiubah
            ? match (true) {
                (int) $skorBaru <= 60 => 'Sangat Kurang',
                (int) $skorBaru <= 70 => 'Kurang',
                (int) $skorBaru <= 80 => 'Cukup',
                (int) $skorBaru <= 90 => 'Baik',
                default => 'Sangat Baik',
            }
            : $supervisi->predikat;

        DB::table('supervisis')
            ->where('id', $id)
            ->update([
                'tindak_lanjut' => $tindakLanjutBaru,
                'skor' => $skorBaru,
                'predikat' => $predikat,
                'feedback_admin' => $feedbackBaru,
                'updated_at' => now(),
            ]);

        $scoreChanged = (string) ($supervisi->skor ?? '') !== (string) ($skorBaru ?? '');
        $feedbackChanged = trim((string) ($supervisi->feedback_admin ?? '')) !== trim((string) ($feedbackBaru ?? ''));
        $followUpChanged = trim((string) ($supervisi->tindak_lanjut ?? '')) !== trim((string) ($tindakLanjutBaru ?? ''));
        if ($scoreChanged || $feedbackChanged || $followUpChanged) {
            $logger->record('supervision.review.updated', Supervisi::findOrFail($id), [
                'skor' => $supervisi->skor,
                'predikat' => $supervisi->predikat,
                'feedback_admin' => $supervisi->feedback_admin,
                'tindak_lanjut' => $supervisi->tindak_lanjut,
            ], [
                'skor' => $skorBaru,
                'predikat' => $predikat,
                'feedback_admin' => $feedbackBaru,
                'tindak_lanjut' => $tindakLanjutBaru,
            ]);
        }
        if ($supervisi->guru_id && ($scoreChanged || $feedbackChanged || $followUpChanged)) {
            $detail = [];

            if ($feedbackChanged && trim((string) ($feedbackBaru ?? '')) !== '') {
                $detail[] = 'feedback';
            }

            if ($followUpChanged && trim((string) ($tindakLanjutBaru ?? '')) !== '') {
                $detail[] = 'catatan tindak lanjut';
            }

            if ($feedbackChanged && trim((string) ($feedbackBaru ?? '')) !== '') {
                $pesan = 'Feedback supervisi ditambahkan';
            } elseif ($detail !== []) {
                $pesan = Admin::currentRoleLabel().' memperbarui '.implode(', ', $detail).' pada supervisi '.($supervisi->mata_pelajaran ?: '').'.';
            } else {
                $pesan = 'Hasil supervisi '.($supervisi->mata_pelajaran ?: '').' telah diperbarui.';
            }

            if ($scoreChanged || $detail !== []) {
                Guru::find($supervisi->guru_id)?->notify(new GuruActivityNotification(
                    'supervisi_penilaian',
                    'Hasil supervisi diperbarui',
                    $pesan,
                    'supervisi'
                ));
            }
        }

        return redirect()
            ->route('admin.supervisi.index')
            ->with('success', 'Feedback supervisi berhasil disimpan.');
    }

    public function destroy($id, ActivityLogger $logger)
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        $record = Supervisi::findOrFail($id);
        $before = $record->only(['guru_id', 'tanggal', 'jam', 'mata_pelajaran', 'semester', 'status']);
        DB::transaction(function () use ($id, $record, $before, $logger): void {
            DB::table('supervisis')->where('id', $id)->delete();
            $logger->record('supervision.deleted', $record, $before, null);
        });

        return redirect()
            ->route('admin.supervisi.index')
            ->with('success', 'Jadwal supervisi berhasil dihapus.');
    }

    public function show($id)
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        $item = DB::table('supervisis')
            ->leftJoin('gurus', 'supervisis.guru_id', '=', 'gurus.id')
            ->select(
                'supervisis.*',
                'gurus.nama_lengkap'
            )
            ->where('supervisis.id', $id)
            ->first();

        if (!$item) {
            abort(404);
        }

        return view('admin.supervisi.show', compact('item'));
    }

    public function feedback($id)
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('login');
        }

        $item = DB::table('supervisis')
            ->leftJoin('gurus', 'supervisis.guru_id', '=', 'gurus.id')
            ->select(
                'supervisis.*',
                'gurus.nama_lengkap'
            )
            ->where('supervisis.id', $id)
            ->first();

        if (!$item) {
            abort(404);
        }

        abort_unless(
            strtolower((string) $item->status) === 'selesai',
            403,
            'Feedback hanya tersedia untuk supervisi yang telah selesai.'
        );

        $admin = Admin::find(session('admin_id'));
        $guruAdminId = $admin?->resolvedGuru()?->id;
        $canRate = $guruAdminId === null || (int) $item->guru_id !== (int) $guruAdminId;
        $isWakilKurikulum = app(AccessControlService::class)->hasRole('admin_kurikulum');

        return view('admin.supervisi.feedback', compact('item', 'isWakilKurikulum', 'canRate'));
    }
}
