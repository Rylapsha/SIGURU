@extends('layouts.app')

@section('content')
<div class="container-fluid py-5">
    <div class="mb-5">
        <x-back-button :fallback="route('guru.supervisi')" />
    </div>

    <div class="mb-5">
        <h1 class="fw-bold text-gray-900">Feedback Supervisi</h1>
        <p class="text-muted mb-0">Komentar dan tindak lanjut dari supervisor.</p>
    </div>

    <div class="row g-5 align-items-stretch">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title fw-bold">Komentar Supervisor</h3>
                </div>
                <div class="card-body">
                    <p class="mb-0" style="white-space: pre-line">{{ $supervisi->feedback_admin ?: 'Feedback supervisor belum tersedia.' }}</p>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title fw-bold">Catatan Tindak Lanjut</h3>
                </div>
                <div class="card-body">
                    <p class="mb-0" style="white-space: pre-line">{{ $supervisi->tindak_lanjut ?: 'Tindak lanjut belum tersedia.' }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
