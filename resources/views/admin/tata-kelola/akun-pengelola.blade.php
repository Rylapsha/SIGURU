@extends('layouts.admin')

@section('title', 'Akun Pengelola')
@section('page_title', 'Akun Pengelola')

@section('content')
<div class="container-fluid py-5">
    <div class="card dashboard-panel overflow-hidden mb-6">
        <div class="card-header border-0 pt-6">
            <h3 class="card-title fw-bold">Daftar akun pengelola</h3>
        </div>
        <div class="card-body pt-2">
            <div class="table-responsive">
                <table class="table table-row-bordered align-middle gy-4">
                    <thead>
                        <tr class="text-muted text-uppercase fs-7 fw-bold">
                            <th>Identitas Guru Terkait</th>
                            <th>Jabatan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adminAccounts as $admin)
                        @php($activePositionAssignments = $admin->positionAssignments->filter(fn ($assignment) => !$assignment->cancelled_at && $assignment->starts_at <= now() && (!$assignment->ends_at || $assignment->ends_at > now())))
                            @php($isActivePrincipal = $activePositionAssignments->contains(fn ($assignment) => $assignment->position?->slug === 'kepala_sekolah'))
                            @php($guruIdentity = $admin->linkedGuru ?? $admin->guru)
                            <tr>
                                <td>
                                    @if($guruIdentity)
                                    <span class="fw-semibold">{{ $guruIdentity->nama_lengkap }}</span>
                                    <div class="text-muted fs-7">NIP {{ $guruIdentity->nip }}</div>
                                    @else
                                    <span class="fw-semibold">{{ $admin->nama_lengkap }}</span>
                                    <div class="text-muted fs-7">NIP {{ $admin->nip }}</div>
                                    @endif
                                </td>
                                <td>
                                    @forelse($activePositionAssignments as $assignment)
                                    <span class="badge badge-light-info me-1">{{ $assignment->position?->name }}</span>
                                    @empty
                                    <span class="text-muted">Belum ditetapkan</span>
                                    @endforelse
                                </td>
                                <td class="text-end">
                                    @if($isActivePrincipal && app(\App\Services\AccessControlService::class)->allows('admin.positions.remove_principal'))
                                    <div class="d-inline-flex gap-2">
                                    <form method="POST" action="{{ route('admin.governance.accounts.remove-principal-position', $admin) }}" class="d-inline" onsubmit="return confirm('Hapus jabatan Kepala Sekolah dari guru ini? Akun Gurunya tetap aktif.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light-danger">Hapus Jabatan</button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-light-danger" disabled aria-disabled="true" title="Wakasek tidak dapat menghapus seluruh akun pengelola.">Hapus</button>
                                    </div>
                                    @elseif(app(\App\Services\AccessControlService::class)->allows('admin.users.manage'))
                                    @if($isActivePrincipal)
                                    <button type="button" class="btn btn-sm btn-light-danger" disabled title="Tetapkan Kepala Sekolah pengganti terlebih dahulu">Hapus</button>
                                    @else
                                    <form method="POST" action="{{ route('admin.governance.accounts.destroy', $admin) }}" class="d-inline" onsubmit="return confirm('Cabut seluruh akses pengelola untuk guru ini? Riwayat jabatan akan tetap disimpan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light-danger">Hapus</button>
                                    </form>
                                    @endif
                                    @elseif(app(\App\Services\AccessControlService::class)->allows('admin.positions.manage'))
                                    <button type="button" class="btn btn-sm btn-light-danger" disabled aria-disabled="true" title="Wakasek tidak dapat menghapus seluruh akun pengelola.">Hapus</button>
                                    @else
                                    <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-8">Belum ada akun pengelola.</td>
                            </tr>
                            @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @permission('admin.positions.manage')
    <div class="card dashboard-panel">
        <div class="card-header border-0 pt-6">
            <h3 class="card-title fw-bold">Ganti akun pengelola</h3>
        </div>
        <div class="card-body pt-2">
            <form method="POST" action="{{ route('admin.governance.accounts.link-guru') }}" class="row g-4 align-items-end">
                @csrf
                <div class="col-12 col-lg-5">
                    <label class="form-label fw-semibold" for="link-guru">Guru aktif</label>
                    <select id="link-guru" name="guru_id" class="form-select form-select-solid" data-menu-portal="true" required>
                        <option value="">Pilih guru</option>
                        @foreach($availableGurus as $guru)
                        <option value="{{ $guru->id }}" @selected((string) old('guru_id')===(string) $guru->id)>
                            {{ $guru->nama_lengkap }} — {{ $guru->nip }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-4">
                    <label class="form-label fw-semibold" for="link-position">Jabatan</label>
                    <select id="link-position" name="position_slug" class="form-select form-select-solid" data-menu-portal="true" required>
                        <option value="">Pilih jabatan</option>
                        <option value="kepala_sekolah" @selected(old('position_slug')==='kepala_sekolah' )>Kepala Sekolah</option>
                        <option value="wakil_kurikulum" @selected(old('position_slug')==='wakil_kurikulum' )>Wakasek Kurikulum</option>
                    </select>
                </div>
                <div class="col-12 col-lg-3 d-grid">
                    <button class="btn btn-primary" type="submit" @disabled($availableGurus->isEmpty())>
                        <i class="bi bi-person-check me-2"></i>Tetapkan jabatan
                    </button>
                </div>
            </form>
            @if($availableGurus->isEmpty())
            <div class="text-muted fs-7 mt-4">Belum ada akun guru aktif.</div>
            @endif
        </div>
    </div>
    @endpermission
</div>
@endsection
