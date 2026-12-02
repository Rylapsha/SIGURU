@extends('layouts.app')

@section('title', 'Edit Profil - SIGURU')
@section('page_title', 'Edit Profil')
@section('header_search', 'false')

@section('content')
<div class="container-fluid py-5">
    <div class="mb-5">
        <x-back-button :fallback="route('profil')" />
    </div>

    <div class="mb-5">
        <h1 class="fw-bold text-gray-900 mb-1">Edit Profil</h1>
        <p class="text-muted mb-0">Perbarui tanggal lahir Anda.</p>
    </div>

    <div class="card dashboard-panel">
        <div class="card-header">
            <h3 class="card-title fw-bold">Informasi Profil</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('profil.tanggal-lahir.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-4 mb-5">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nama Lengkap</label>
                        <div class="form-control bg-light">{{ $guru->nama_lengkap ?: '-' }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">NIP</label>
                        <div class="form-control bg-light">{{ $guru->nip ?: '-' }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Golongan</label>
                        <div class="form-control bg-light">{{ $guru->golongan ?: '-' }}</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Mata Pelajaran</label>
                        <div class="form-control bg-light">{{ $guru->mata_pelajaran ?: '-' }}</div>
                    </div>
                </div>

                <div class="mb-5" style="max-width: 360px;">
                    <label for="tanggal_lahir" class="form-label fw-semibold">Tanggal Lahir</label>
                    <input
                        type="date"
                        id="tanggal_lahir"
                        name="tanggal_lahir"
                        class="form-control @error('tanggal_lahir') is-invalid @enderror"
                        value="{{ old('tanggal_lahir', $guru->tanggal_lahir?->format('Y-m-d')) }}"
                        max="{{ now()->format('Y-m-d') }}">
                    @error('tanggal_lahir')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Kosongkan jika tanggal lahir belum ingin diisi.</div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('profil') }}" class="btn btn-light">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
