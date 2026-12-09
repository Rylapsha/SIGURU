@extends('layouts.admin')

@section('title', 'Edit Profil')
@section('page_title', 'Edit Profil')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-5">
        <x-back-button :fallback="route('admin.profil')" />
    </div>

    <div class="mb-6">
        <h2 class="fw-bold text-gray-900 mb-1">Edit Profil</h2>
        <div class="text-muted fs-6">Perbarui tanggal lahir Anda.</div>
    </div>

    <div class="card dashboard-panel">
        <div class="card-header border-0 pb-3">
            <h3 class="card-title fw-bold text-gray-800 mb-0">Informasi Profil</h3>
        </div>
        <div class="card-body pt-0">
            <form action="{{ route('admin.profil.tanggal-lahir.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-4 mb-5">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nama Lengkap</label>
                        <div class="form-control bg-light">{{ $admin->guru?->nama_lengkap ?: ($admin->nama_lengkap ?: $admin->username) }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">NIP</label>
                        <div class="form-control bg-light">{{ $admin->nip ?: 'Belum diisi' }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Golongan</label>
                        <div class="form-control bg-light">{{ $admin->guru?->golongan ?: ($admin->golongan ?: 'Tidak ada') }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Mata Pelajaran</label>
                        <div class="form-control bg-light">{{ $admin->guru?->mata_pelajaran ?: ($admin->mata_pelajaran ?: 'Tidak ada') }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Peran</label>
                        <div class="form-control bg-light">{{ $admin->role_label }}</div>
                    </div>
                </div>

                <div class="mb-5" style="max-width: 360px;">
                    <label for="tanggal_lahir" class="form-label fw-semibold">Tanggal Lahir</label>
                    <input
                        type="date"
                        id="tanggal_lahir"
                        name="tanggal_lahir"
                        class="form-control @error('tanggal_lahir') is-invalid @enderror"
                        value="{{ old('tanggal_lahir', ($admin->guru?->tanggal_lahir ?: $admin->tanggal_lahir)?->format('Y-m-d')) }}"
                        max="{{ now()->format('Y-m-d') }}">
                    @error('tanggal_lahir')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Kosongkan jika tanggal lahir belum ingin diisi.</div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.profil') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
