<?php

namespace App\Http\Controllers;

use App\Models\MataPelajaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Services\ActivityLogger;

class AdminMataPelajaranController extends Controller
{
    public function index(Request $request)
    {
        $this->pastikanAdmin();

        $mataPelajarans = MataPelajaran::query()
            ->when($request->filled('cari'), function ($query) use ($request) {
                $query->where('nama', 'like', '%' . trim($request->cari) . '%');
            })
            ->orderBy('nama')
            ->paginate(5)
            ->withQueryString();

        return view('admin.mata-pelajaran.index', compact('mataPelajarans'));
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $this->pastikanAdmin();

        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:100', 'unique:mata_pelajarans,nama'],
        ], [
            'nama.required' => 'Nama mata pelajaran wajib diisi.',
            'nama.max' => 'Nama mata pelajaran maksimal 100 karakter.',
            'nama.unique' => 'Mata pelajaran sudah ada.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.mata-pelajaran.index')
                ->withErrors($validator)
                ->withInput();
        }

        $mataPelajaran = MataPelajaran::create([
            'nama' => trim($request->nama),
        ]);
        $logger->record('subject.created', $mataPelajaran, null, ['nama' => $mataPelajaran->nama]);

        return redirect()->route('admin.mata-pelajaran.index')
            ->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, MataPelajaran $mataPelajaran, ActivityLogger $logger)
    {
        $this->pastikanAdmin();

        $validator = Validator::make($request->all(), [
            'nama' => [
                'required',
                'string',
                'max:100',
                'unique:mata_pelajarans,nama,' . $mataPelajaran->id,
            ],
        ], [
            'nama.required' => 'Nama mata pelajaran wajib diisi.',
            'nama.max' => 'Nama mata pelajaran maksimal 100 karakter.',
            'nama.unique' => 'Mata pelajaran sudah ada.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.mata-pelajaran.index')
                ->withErrors($validator)
                ->withInput();
        }

        $before = ['nama' => $mataPelajaran->nama];
        $mataPelajaran->update([
            'nama' => trim($request->nama),
        ]);
        $logger->record('subject.updated', $mataPelajaran, $before, ['nama' => $mataPelajaran->nama]);

        return redirect()->route('admin.mata-pelajaran.index')
            ->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(MataPelajaran $mataPelajaran, ActivityLogger $logger)
    {
        $this->pastikanAdmin();

        $before = ['nama' => $mataPelajaran->nama];
        $mataPelajaran->delete();
        $logger->record('subject.deleted', $mataPelajaran, $before, null);

        return redirect()->route('admin.mata-pelajaran.index')
            ->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    private function pastikanAdmin(): void
    {
        abort_unless(session()->has('admin_id'), 403, 'Akses pengelola sekolah diperlukan.');
    }
}
