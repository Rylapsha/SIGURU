<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Guru;
use App\Models\Role;
use App\Models\UserAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentGovernanceService
{
    public function __construct(
        private ActivityLogger $activityLogger,
        private AdminAccountLinkService $accountLinker
    )
    {
    }

    public function grant(Guru $guru, Role $role, Admin $actor, ?string $reason = null): UserAssignment
    {
        if (! $role->is_assignable) {
            throw ValidationException::withMessages(['role_id' => 'Role ini berasal dari jabatan dan tidak dapat diberikan manual.']);
        }

        if (! $guru->is_active) {
            throw ValidationException::withMessages(['guru_id' => 'Penugasan tambahan hanya dapat diberikan kepada akun guru yang aktif.']);
        }

        return DB::transaction(function () use ($guru, $role, $actor, $reason) {
            Guru::query()->whereKey($guru->id)->lockForUpdate()->firstOrFail();
            $this->accountLinker->linkGuru($guru);

            $alreadyActive = UserAssignment::query()
                ->where('guru_id', $guru->id)
                ->where('role_id', $role->id)
                ->whereNull('revoked_at')
                ->whereNull('cancelled_at')
                ->where('granted_at', '<=', now())
                ->lockForUpdate()
                ->exists();

            if ($alreadyActive) {
                throw ValidationException::withMessages(['role_id' => 'Penugasan role tersebut masih aktif untuk guru ini.']);
            }

            $assignment = UserAssignment::query()->create([
                'guru_id' => $guru->id,
                'role_id' => $role->id,
                'granted_by' => $actor->id,
                'granted_at' => now(),
                'reason' => $reason,
            ]);

            $this->activityLogger->record('assignment.granted', $assignment, null, [
                'guru_id' => $guru->id,
                'role' => $role->slug,
                'granted_at' => $assignment->granted_at->toDateTimeString(),
            ], ['reason' => $reason]);

            return $assignment->load(['guru', 'role', 'grantedBy']);
        });
    }

    public function revoke(UserAssignment $assignment, Admin $actor, ?string $reason = null): UserAssignment
    {
        return DB::transaction(function () use ($assignment, $actor, $reason) {
            $assignment = UserAssignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();

            if ($assignment->revoked_at || $assignment->cancelled_at) {
                throw ValidationException::withMessages(['assignment' => 'Penugasan ini sudah tidak aktif.']);
            }

            $assignment->update([
                'revoked_at' => now(),
                'revoked_by' => $actor->id,
                'reason' => $reason ?: $assignment->reason,
            ]);

            $this->activityLogger->record('assignment.revoked', $assignment, [
                'revoked_at' => null,
            ], [
                'revoked_at' => $assignment->revoked_at?->toDateTimeString(),
            ], ['reason' => $reason]);

            return $assignment->load(['guru', 'role', 'grantedBy', 'revokedBy']);
        });
    }
}
