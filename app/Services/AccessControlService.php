<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Guru;
use App\Models\PositionAssignment;
use App\Models\Role;
use App\Models\UserAssignment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class AccessControlService
{
    public function rolesForCurrentUser(): Collection
    {
        $admin = $this->currentAdmin();

        if ($admin) {
            return $this->rolesForAdmin($admin);
        }

        $guru = Auth::guard('web')->user();

        return $guru instanceof Guru ? $this->rolesForGuru($guru) : collect();
    }

    public function rolesForAdmin(Admin $admin): Collection
    {
        $roles = $this->positionRolesForAdmin($admin);

        if ($roles->isEmpty() && ! $this->hasPositionHistory($admin)) {
            $legacySlug = match (Admin::normalizeRole($admin->role ?? 'kepala_sekolah')) {
                'kepala_sekolah' => 'admin_utama',
                'wakil_kurikulum' => 'admin_kurikulum',
                default => null,
            };

            if ($legacySlug) {
                $roles->push(Role::query()->with('permissions')->where('slug', $legacySlug)->first());
            }
        }

        $guru = $admin->resolvedGuru();

        if ($guru) {
            $roles = $roles->merge($this->rolesForGuru($guru, includeLinkedAdmin: false));
        }

        return $roles->filter()->unique('slug')->values();
    }

    public function rolesForGuru(Guru $guru, bool $includeLinkedAdmin = true): Collection
    {
        $roles = collect();
        $baseRole = Role::query()->with('permissions')->where('slug', 'guru')->first();

        if ($baseRole) {
            $roles->push($baseRole);
        }

        $assignedRoles = Role::query()
            ->with('permissions')
            ->whereIn('id', UserAssignment::query()
                ->select('role_id')
                ->where('guru_id', $guru->id)
                ->where('granted_at', '<=', now())
                ->whereNull('cancelled_at')
                ->where(fn ($query) => $query->whereNull('revoked_at')->orWhere('revoked_at', '>', now())))
            ->get();

        $roles = $roles->merge($assignedRoles);

        if ($includeLinkedAdmin) {
            $admin = Admin::query()->where('guru_id', $guru->id)->first();

            if (! $admin) {
                $admin = Admin::query()
                    ->whereNull('guru_id')
                    ->where(fn ($query) => $query->where('nip', $guru->nip)
                        ->orWhere('username', $guru->nip))
                    ->first();
            }

            if ($admin) {
                $adminPositionRoles = $this->positionRolesForAdmin($admin);
                $roles = $roles->merge($adminPositionRoles);

                if ($adminPositionRoles->isEmpty() && ! $this->hasPositionHistory($admin)) {
                    $legacySlug = match (Admin::normalizeRole($admin->role ?? 'kepala_sekolah')) {
                        'kepala_sekolah' => 'admin_utama',
                        'wakil_kurikulum' => 'admin_kurikulum',
                        default => null,
                    };

                    if ($legacySlug) {
                        $legacyRole = Role::query()->with('permissions')->where('slug', $legacySlug)->first();

                        if ($legacyRole) {
                            $roles->push($legacyRole);
                        }
                    }
                }
            }
        }

        return $roles->filter()->unique('slug')->values();
    }

    public function allows(string $permission): bool
    {
        return $this->rolesForCurrentUser()->contains(
            fn (Role $role) => $role->permissions->contains('slug', $permission)
        );
    }

    public function canLoginAdmin(Admin $admin): bool
    {
        return $this->rolesForAdmin($admin)->contains(fn (Role $role) => $role->slug !== 'guru');
    }

    public function allowsAny(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->allows($permission)) {
                return true;
            }
        }

        return false;
    }

    public function hasRole(string $slug): bool
    {
        return $this->rolesForCurrentUser()->contains('slug', $slug);
    }

    public function roleLabelForAdmin(Admin $admin): string
    {
        $roles = $this->rolesForAdmin($admin);

        foreach ([
            'admin_utama' => 'Kepala Sekolah',
            'admin_kurikulum' => 'Wakil Kepala Sekolah Bidang Kurikulum',
            'pengelola_supervisi' => 'Pengelola Supervisi',
            'pengelola_dokumen' => 'Pengelola Dokumen',
        ] as $slug => $label) {
            if ($roles->contains('slug', $slug)) {
                return $label;
            }
        }

        return $roles->first()?->name ?? 'Pengelola Sekolah';
    }

    public function sessionRoleForAdmin(Admin $admin): string
    {
        $roles = $this->positionRolesForAdmin($admin);

        if ($roles->isEmpty() && ! $this->hasPositionHistory($admin)) {
            return Admin::normalizeRole($admin->role ?? 'kepala_sekolah') ?? 'pengelola';
        }

        if ($roles->contains('slug', 'admin_utama')) {
            return 'kepala_sekolah';
        }

        if ($roles->contains('slug', 'admin_kurikulum')) {
            return 'wakil_kurikulum';
        }

        return 'pengelola';
    }

    public function hasActiveManagementPosition(Admin $admin): bool
    {
        return in_array($this->sessionRoleForAdmin($admin), ['kepala_sekolah', 'wakil_kurikulum'], true);
    }

    public function currentAdmin(): ?Admin
    {
        $adminId = session('admin_id');

        return $adminId ? Admin::find($adminId) : null;
    }

    private function positionRolesForAdmin(Admin $admin): Collection
    {
        return Role::query()
            ->with('permissions')
            ->whereIn('id', PositionAssignment::query()
                ->join('positions', 'position_assignments.position_id', '=', 'positions.id')
                ->select('positions.role_id')
                ->where('position_assignments.admin_id', $admin->id)
                ->whereNull('position_assignments.cancelled_at')
                ->where('position_assignments.starts_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('position_assignments.ends_at')
                    ->orWhere('position_assignments.ends_at', '>', now())))
            ->get();
    }

    private function hasPositionHistory(Admin $admin): bool
    {
        return PositionAssignment::query()->where('admin_id', $admin->id)->exists();
    }
}
