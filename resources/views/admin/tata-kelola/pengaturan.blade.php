@extends('layouts.admin')

@section('title', 'Pengaturan Sekolah')
@section('page_title', 'Pengaturan Sekolah')

@section('content')
<div class="container-fluid py-5">
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0 ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="card dashboard-panel w-100">
        <div class="card-header border-0 pt-6"><div><h3 class="card-title fw-bold">Tahun ajaran dan semester aktif</h3><div class="text-muted fs-7">Periode ini menjadi nilai awal untuk dokumen dan dashboard.</div></div></div>
        <div class="card-body pt-2">
            <form method="POST" action="{{ route('admin.governance.settings.update') }}" class="row g-5">
                @csrf @method('PUT')
                <div class="col-12">
                    <label class="form-label fw-semibold" for="academic-year">Tahun ajaran</label>
                    <input id="academic-year" type="text" name="academic_year" class="form-control form-control-solid" value="{{ old('academic_year', $period['academic_year']) }}" placeholder="2026/2027" pattern="\d{4}/\d{4}" maxlength="9" required>
                    <div class="form-text">Gunakan dua tahun berurutan, misalnya 2026/2027.</div>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="semester">Semester</label>
                    <select id="semester" name="semester" class="form-select form-select-solid" required>
                        <option value="1" @selected(old('semester', $period['semester']) === '1')>Semester 1</option>
                        <option value="2" @selected(old('semester', $period['semester']) === '2')>Semester 2</option>
                    </select>
                </div>
                <div class="col-12"><button type="submit" class="btn btn-primary"><i class="bi bi-save me-2"></i>Simpan pengaturan</button></div>
            </form>
        </div>
    </div>

    <div class="card dashboard-panel mt-6 w-100">
        <div class="card-header border-0 pt-6">
            <h3 class="card-title fw-bold">Riwayat Tahun Ajaran</h3>
        </div>
        <div class="card-body pt-2">
            <div class="table-responsive">
                <table class="table table-row-bordered align-middle gy-4 mb-0">
                    <thead>
                        <tr class="text-muted text-uppercase fs-7 fw-bold">
                            <th>Tahun Ajaran</th>
                            <th>Status</th>
                            <th>Dokumen</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($academicYears as $year)
                            @php($isActiveYear = $year->academic_year === $period['academic_year'])
                            <tr>
                                <td class="fw-semibold">{{ $year->academic_year }}</td>
                                <td>
                                    @if($isActiveYear)
                                        <span class="badge badge-light-success">Aktif</span>
                                    @else
                                        <span class="badge badge-light-secondary">Riwayat</span>
                                    @endif
                                </td>
                                <td>{{ $year->documents_count }}</td>
                                <td class="text-end">
                                    @if($isActiveYear)
                                        <button type="button" class="btn btn-sm btn-light-danger" disabled title="Tahun ajaran aktif tidak dapat dihapus">Hapus</button>
                                    @elseif((int) $year->documents_count > 0)
                                        <button type="button" class="btn btn-sm btn-light-danger" disabled title="Tahun ajaran masih digunakan oleh dokumen">Hapus</button>
                                    @else
                                        <form method="POST" action="{{ route('admin.governance.settings.academic-years.destroy', $year->id) }}" class="d-inline" onsubmit="return confirm('Hapus tahun ajaran ini dari riwayat?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light-danger">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-8">Belum ada riwayat tahun ajaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
