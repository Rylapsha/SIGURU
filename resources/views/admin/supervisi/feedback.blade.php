@extends('layouts.admin')

@section('title', 'Feedback Supervisi')
@section('page_title', 'Feedback Supervisi')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-5">
        <x-back-button :fallback="route('admin.supervisi.index')" />
    </div>

    <div class="mb-6">
        <h2 class="fw-bold text-gray-900 mb-1">Feedback Supervisi</h2>
        <div class="text-muted fs-6">Isi komentar, nilai, dan catatan tindak lanjut untuk supervisi ini.</div>
    </div>

    @if ($isWakilKurikulum)
    @if ($canRate)
    <form action="{{ route('admin.supervisi.penilaian', $item->id) }}" method="POST">
        @csrf
        @method('PATCH')

        <div class="row g-6 align-items-stretch">
            <div class="col-xl-6">
                <div class="card dashboard-panel h-100">
            <div class="card-header border-0 pb-3">
                <h3 class="card-title fw-bold text-gray-800 mb-0">Komentar & Nilai Supervisi</h3>
            </div>
            <div class="card-body pt-0 d-flex flex-column">
                @if (filled($item->komentar_admin))
                <div class="mb-5">
                    <div class="fw-semibold text-gray-700 mb-2">Komentar pada Jadwal</div>
                    <p class="mb-0" style="white-space: pre-line">{{ $item->komentar_admin }}</p>
                </div>
                @endif

                <div class="mb-5 order-2">
                    <label for="skor" class="form-label fw-semibold">Nilai Supervisi</label>
                    <input
                        type="number"
                        id="skor"
                        name="skor"
                        min="0"
                        max="100"
                        step="1"
                        inputmode="numeric"
                        class="form-control @error('skor') is-invalid @enderror"
                        value="{{ old('skor') }}"
                        placeholder="Masukkan nilai 0–100">
                    @error('skor')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-5 order-1">
                    <label for="feedback_admin" class="form-label fw-semibold">Komentar</label>
                    <textarea id="feedback_admin" name="feedback_admin" rows="5" class="form-control" placeholder="Tuliskan komentar untuk guru...">{{ old('feedback_admin', $item->feedback_admin) }}</textarea>
                    <div class="form-text text-muted">Komentar akan ditampilkan kepada guru.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card dashboard-panel h-100">
            <div class="card-header border-0 pb-3">
                <h3 class="card-title fw-bold text-gray-800 mb-0">Catatan Tindak Lanjut</h3>
            </div>
            <div class="card-body pt-0">
                <textarea id="tindak_lanjut" name="tindak_lanjut" rows="12" class="form-control" placeholder="Tuliskan tindak lanjut...">{{ old('tindak_lanjut', $item->tindak_lanjut) }}</textarea>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-end mt-6">
    <button type="submit" class="btn btn-primary">Simpan</button>
</div>
    </form>
    @else
    <div class="card dashboard-panel">
        <div class="card-header border-0 pb-3">
            <h3 class="card-title fw-bold text-gray-800 mb-0">Komentar dan Tindak Lanjut</h3>
        </div>
        <div class="card-body pt-0">
            @if (filled($item->komentar_admin))
            <div class="mb-5">
                <div class="fw-semibold text-gray-700 mb-2">Komentar pada Jadwal</div>
                <p class="mb-0" style="white-space: pre-line">{{ $item->komentar_admin }}</p>
            </div>
            @endif

            <div class="mb-5">
                <div class="fw-semibold text-gray-700 mb-2">Komentar Supervisor</div>
                <p class="mb-0" style="white-space: pre-line">{{ $item->feedback_admin ?: 'Feedback supervisor belum tersedia.' }}</p>
            </div>

            <div>
                <div class="fw-semibold text-gray-700 mb-2">Catatan Tindak Lanjut</div>
                <p class="mb-0" style="white-space: pre-line">{{ $item->tindak_lanjut ?: 'Tindak lanjut belum tersedia.' }}</p>
            </div>
        </div>
    </div>
    @endif
    @else
    <form action="{{ route('admin.supervisi.penilaian', $item->id) }}" method="POST">
        @csrf
        @method('PATCH')

        <div class="row g-6 align-items-stretch">
            <div class="col-xl-6">
                <div class="card dashboard-panel h-100">
                    <div class="card-header border-0 pb-3">
                        <h3 class="card-title fw-bold text-gray-800 mb-0">Komentar & Nilai Supervisi</h3>
                    </div>
                    <div class="card-body pt-0">
                        <div class="mb-5">
                            <label for="feedback_admin" class="form-label fw-semibold">Komentar</label>
                            <textarea id="feedback_admin" name="feedback_admin" rows="5" class="form-control" placeholder="Tuliskan komentar untuk guru...">{{ old('feedback_admin', $item->feedback_admin) }}</textarea>
                            <div class="form-text text-muted">Komentar akan ditampilkan kepada guru.</div>
                        </div>


                        <div class="mb-4">
                            <label for="skor" class="form-label fw-semibold">Nilai Supervisi</label>
                            <input
                                type="number"
                                id="skor"
                                name="skor"
                                min="0"
                                max="100"
                                step="1"
                                inputmode="numeric"
                                class="form-control @error('skor') is-invalid @enderror"
                                value="{{ old('skor', $item->skor) }}"
                                placeholder="Masukkan nilai 0–100"
                                aria-describedby="skor-rentang skor-predikat">
                            @error('skor')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div id="skor-predikat" class="form-text fw-semibold mt-2" aria-live="polite">Masukkan nilai untuk melihat predikat.</div>
                        </div>

                    </div>
                </div>
            </div>

            <div class="col-xl-6">
                <div class="card dashboard-panel h-100">
                    <div class="card-header border-0 pb-3">
                        <h3 class="card-title fw-bold text-gray-800 mb-0">Catatan Tindak Lanjut</h3>
                    </div>
                    <div class="card-body pt-0">    
                        <textarea id="tindak_lanjut" name="tindak_lanjut" rows="12" class="form-control" placeholder="Tuliskan tindak lanjut...">{{ old('tindak_lanjut', $item->tindak_lanjut) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-6">
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
    @endif
</div>

@unless ($isWakilKurikulum)
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const input = document.getElementById('skor');
        const predikat = document.getElementById('skor-predikat');

        if (!input || !predikat) return;

        function perbaruiPredikat() {
            const rawValue = input.value.trim();

            if (rawValue === '') {
                predikat.textContent = 'Masukkan nilai untuk melihat predikat.';
                input.setCustomValidity('');
                return;
            }

            const nilai = Number(rawValue);
            let label = '';

            if (!Number.isInteger(nilai) || nilai < 0 || nilai > 100) {
                predikat.textContent = 'Nilai harus berupa bilangan bulat antara 0 dan 100.';
                input.setCustomValidity('Nilai harus berupa bilangan bulat antara 0 dan 100.');
                return;
            } else if (nilai <= 60) {
                label = 'Sangat Kurang';
            } else if (nilai <= 70) {
                label = 'Kurang';
            } else if (nilai <= 80) {
                label = 'Cukup';
            } else if (nilai <= 90) {
                label = 'Baik';
            } else {
                label = 'Sangat Baik';
            }

            predikat.textContent = 'Predikat: ' + label;
            input.setCustomValidity('');
        }

        input.addEventListener('input', perbaruiPredikat);
        perbaruiPredikat();
    });
</script>
@endunless
@endsection
