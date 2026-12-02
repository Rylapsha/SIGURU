@extends('layouts.app')

@section('content')
@php
    $nilai = $supervisi->skor;
    $predikat = match (true) {
        $nilai === null => null,
        (int) $nilai <= 60 => 'Sangat Kurang',
        (int) $nilai <= 70 => 'Kurang',
        (int) $nilai <= 80 => 'Cukup',
        (int) $nilai <= 90 => 'Baik',
        (int) $nilai <= 100 => 'Sangat Baik',
        default => null,
    };
@endphp

<div class="container-fluid py-5">
    <div class="mb-5">
        <x-back-button :fallback="route('guru.supervisi')" />
    </div>

    <div class="mb-5">
        <h1 class="fw-bold text-gray-900">Feedback Supervisi</h1>
        <p class="text-muted mb-0">Komentar, nilai, dan tindak lanjut dari supervisor.</p>
    </div>

    <div class="row g-5 align-items-stretch">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title fw-bold">Komentar & Nilai Supervisi</h3>
                </div>
                <div class="card-body">
                    <div class="mb-5">
                        <div class="fw-semibold text-gray-700 mb-2">Komentar Supervisor</div>
                        <p class="mb-0" style="white-space: pre-line">{{ $supervisi->feedback_admin ?: 'Feedback supervisor belum tersedia.' }}</p>
                    </div>

                    <div class="border-top pt-4">
                        <div class="fw-semibold text-gray-700 mb-2">Nilai Supervisi</div>
                        @if ($nilai !== null)
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <span class="fs-2 fw-bold text-gray-900">{{ $nilai }}</span>
                                @if ($predikat)
                                    <span class="badge badge-light-primary fs-7">{{ $predikat }}</span>
                                @else
                                    <span class="text-muted fs-7">Predikat belum tersedia</span>
                                @endif
                            </div>
                        @else
                            <p class="text-muted mb-0">Nilai belum tersedia.</p>
                        @endif
                    </div>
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
