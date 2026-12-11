<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Guru;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public function record(
        string $action,
        ?Model $subject = null,
        ?array $before = null,
        ?array $after = null,
        array $metadata = [],
        ?string $actorNameOverride = null,
        ?string $actorNipOverride = null
    ): ActivityLog {
        $adminId = session('admin_id');
        $user = Auth::guard('web')->user();
        $admin = $adminId ? Admin::find($adminId) : null;
        $actorName = $admin?->nama_lengkap ?? ($user instanceof Guru ? $user->nama_lengkap : null);
        $actorNip = $admin?->nip ?? ($user instanceof Guru ? $user->nip : null);

        return ActivityLog::query()->create([
            'actor_admin_id' => $adminId ?: null,
            'actor_guru_id' => $user instanceof Guru ? $user->id : null,
            'actor_name' => $actorNameOverride ?? $actorName,
            'actor_nip' => $actorNipOverride ?? $actorNip,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'before_values' => $before,
            'after_values' => $after,
            'metadata' => $metadata,
        ]);
    }
}
