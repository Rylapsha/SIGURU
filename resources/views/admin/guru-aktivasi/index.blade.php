@extends('layouts.admin')

@section('title', 'Aktivasi Akun Guru - SIGURU')
@section('page_title', 'Aktivasi Akun Guru')

@section('content')
<div class="container-fluid py-5">
    <section class="card dashboard-panel activation-guru-panel table-filter-panel">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 table-filter-layer">
            <h2 class="card-title m-0">Status Akun Guru</h2>

            <div class="activation-guru-toolbar">
                @if ($jumlahBelumAktif > 0)
                <form method="POST" action="{{ route('admin.aktivasi-guru.export') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-file-earmark-spreadsheet me-2"></i>
                        Buat kode aktivasi semua guru
                    </button>
                </form>
                @endif

                <form method="GET" action="{{ route('admin.aktivasi-guru.index') }}" class="activation-guru-search-filter">
                    <label for="activation-guru-search" class="visually-hidden">Cari nama atau NIP guru</label>
                    <div class="input-group activation-guru-search align-items-center">
                        <input id="activation-guru-search" type="search" name="search" value="{{ $search }}"
                            class="form-control form-control-solid" placeholder="Cari nama atau NIP guru..."
                            aria-label="Cari nama atau NIP guru">
                        <button type="submit" class="btn btn-icon btn-light-primary ms-2" aria-label="Cari guru" title="Cari guru">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>

                    <div class="dropdown activation-guru-filter">
                        <button type="button" class="btn btn-light btn-icon" data-bs-toggle="dropdown"
                            data-bs-auto-close="outside" aria-label="Filter status akun" title="Filter status akun">
                            <i class="bi bi-funnel fs-4"></i>
                            <span class="visually-hidden">Filter</span>
                        </button>

                        <div class="dropdown-menu dropdown-menu-end p-4 shadow-sm activation-guru-filter-menu">
                            <div class="fw-bold text-gray-800 mb-3">Filter Status Akun</div>
                            <label for="activation-guru-status" class="form-label fw-semibold">Status akun</label>
                            <select id="activation-guru-status" name="status" class="form-select form-select-solid mb-3">
                                <option value="" @selected($status==='' )>Semua status</option>
                                <option value="belum_aktif" @selected($status==='belum_aktif' )>Belum diaktivasi</option>
                                <option value="aktif" @selected($status==='aktif' )>Guru</option>
                                <option value="admin" @selected($status==='admin' )>Pejabat Sekolah</option>
                            </select>

                            <div class="d-flex gap-2">
                                <a href="{{ route('admin.aktivasi-guru.index', $search !== '' ? ['search' => $search] : []) }}"
                                    class="btn btn-light btn-sm flex-grow-1">Reset Filter</a>
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Terapkan</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card-body pt-0">
            @if (session('error'))
            <div class="alert alert-danger mb-5">{{ session('error') }}</div>
            @endif

            @if ($gurus->isEmpty())
            <div class="text-center text-muted py-10">
                {{ $search !== '' || $status !== '' ? 'Tidak ada guru yang cocok dengan pencarian atau filter status.' : 'Belum ada data guru.' }}
            </div>
            @else
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-5 mb-0">
                    <thead>
                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase">
                            <th>Nama Lengkap</th>
                            <th>NIP</th>
                            <th>Status Akun</th>
                            <th>Status Kode</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="fw-semibold text-gray-700">
                        @foreach ($gurus as $guru)
                        @php
                        $adminRole = $adminRoleByNip[$guru->nip] ?? null;
                        @endphp
                        <tr>
                            <td>{{ $guru->nama_tanpa_gelar }}</td>
                            <td>{{ $guru->nip }}</td>
                            <td>
                                @if ($adminRole)
                                <span class="badge badge-light-primary">{{ $adminRole }}</span>
                                @elseif ($guru->is_active)
                                <span class="badge badge-light-success">Guru</span>
                                @else
                                <span class="badge badge-light-warning">Belum diaktivasi</span>
                                @endif
                            </td>
                            <td>
                                @if ($adminRole)
                                <span class="text-muted">&mdash;</span>
                                @elseif ($guru->activation)
                                <span class="badge badge-light-success">Sudah dibuat</span>
                                <div class="text-muted fs-7 mt-1">
                                    @if ($guru->activation->expires_at->isPast())
                                    Kode kedaluwarsa
                                    @else
                                    Berlaku sampai {{ $guru->activation->expires_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                    @endif
                                </div>
                                @elseif ($guru->is_active)
                                <span class="badge badge-light-success">Sudah dibuat</span>

                                @else
                                <span class="badge badge-light-secondary">Belum dibuat</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($adminRole)
                                <span class="text-muted">&mdash;</span>
                                @elseif ($guru->is_active)
                                <form method="POST" action="{{ route('admin.aktivasi-guru.deactivate', $guru) }}"
                                    class="d-inline" data-deactivate-guru-form>
                                    @csrf
                                    <button type="button" class="btn btn-sm btn-light-danger" data-deactivate-guru-button>
                                        <i class="bi bi-person-x me-1"></i>Nonaktifkan Akun
                                    </button>
                                </form>
                                @else
                                <div class="d-flex flex-column align-items-end gap-2">
                                    @if ($guru->activation && ! $guru->activation->expires_at->isPast())
                                    <button type="button" class="btn btn-sm btn-light-primary" disabled
                                        aria-disabled="true" title="Kode aktivasi sudah dibuat">
                                        <i class="bi bi-check2 me-1"></i>Buat Kode
                                    </button>
                                    @else
                                    <form method="POST" action="{{ route('admin.aktivasi-guru.export-one', $guru) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-light-primary">
                                            <i class="bi bi-download me-1"></i>
                                            @if ($guru->activation && $guru->activation->expires_at->isPast())
                                            Reset Kode
                                            @else
                                            Buat Kode
                                            @endif
                                        </button>
                                    </form>
                                    @endif
                                </div>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-column align-items-center mt-5">
                @include('partials.table-pagination', ['paginator' => $gurus])
            </div>
            @endif
        </div>
    </section>
</div>
@endsection

@push('styles')
<style>
    .activation-guru-toolbar,
    .activation-guru-search-filter {
        display: flex;
        align-items: center;
        gap: 0.625rem;
    }

    .activation-guru-toolbar {
        justify-content: flex-end;
        flex-wrap: wrap;
        margin-left: auto;
    }

    .activation-guru-search-filter {
        flex-wrap: nowrap;
        margin: 0;
    }

    .activation-guru-search {
        width: clamp(200px, 26vw, 320px);
        flex: 0 1 auto;
    }

    .activation-guru-filter {
        flex: 0 0 auto;
    }

    .activation-guru-filter-menu {
        width: 280px;
        max-width: calc(100vw - 32px);
    }

    @media (max-width: 767px) {
        .activation-guru-toolbar {
            width: 100%;
            justify-content: flex-start;
            margin-left: 0;
        }

        .activation-guru-search-filter {
            min-width: 0;
            flex: 1 1 100%;
        }

        .activation-guru-search {
            width: auto;
            min-width: 0;
            flex: 1 1 auto;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    document.querySelectorAll('[data-deactivate-guru-button]').forEach((button) => {
        button.addEventListener('click', () => {
            const form = button.closest('[data-deactivate-guru-form]');

            if (typeof window.Swal === 'undefined') {
                form.submit();
                return;
            }

            window.Swal.fire({
                title: 'Nonaktifkan akun guru?',
                text: 'Guru tidak dapat login sampai akun diaktifkan kembali. Dokumen dan data guru tetap tersimpan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, nonaktifkan',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });
</script>
@endpush
