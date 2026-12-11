<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Position;
use App\Models\PositionAssignment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PositionGovernanceService
{
    public function __construct(private ActivityLogger $activityLogger)
    {
    }

    public function appoint(
        Position $position,
        Admin $subject,
        Carbon $startsAt,
        ?Admin $actor,
        ?string $reason = null,
        bool $replaceCurrent = false
    ): PositionAssignment {
        if ($startsAt->lt(now()->subSeconds(5))) {
            throw ValidationException::withMessages(['starts_at' => 'Tanggal efektif jabatan tidak boleh berada di masa lalu.']);
        }

        return DB::transaction(function () use ($position, $subject, $startsAt, $actor, $reason, $replaceCurrent) {
            $position = Position::query()->whereKey($position->id)->lockForUpdate()->firstOrFail();
            $conflicts = PositionAssignment::query()
                ->where('position_id', $position->id)
                ->whereNull('cancelled_at')
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $startsAt))
                ->where('starts_at', '<', $startsAt)
                ->lockForUpdate()
                ->get();

            foreach ($conflicts as $conflict) {
                if (! $replaceCurrent || $conflict->admin_id === $subject->id) {
                    throw ValidationException::withMessages([
                        'position_id' => 'Jabatan tersebut masih dipegang pada tanggal efektif yang dipilih.',
                    ]);
                }

                $before = [
                    'ends_at' => $conflict->ends_at?->toDateTimeString(),
                    'admin_id' => $conflict->admin_id,
                ];
                $conflict->update([
                    'ends_at' => $startsAt,
                    'ended_by' => $actor?->id,
                ]);
                $this->syncLegacyRole($conflict->admin, now());
                $this->activityLogger->record('position.replaced', $conflict, $before, [
                    'ends_at' => $conflict->ends_at?->toDateTimeString(),
                    'admin_id' => $conflict->admin_id,
                ], ['replacement_admin_id' => $subject->id]);
            }

            $futureConflicts = PositionAssignment::query()
                ->where('position_id', $position->id)
                ->whereNull('cancelled_at')
                ->where('starts_at', '>=', $startsAt)
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $startsAt))
                ->lockForUpdate()
                ->get();

            if ($futureConflicts->isNotEmpty() && ! $replaceCurrent) {
                throw ValidationException::withMessages([
                    'position_id' => 'Sudah ada penetapan lain yang bertabrakan dengan tanggal efektif ini.',
                ]);
            }

            foreach ($futureConflicts as $conflict) {
                $before = [
                    'starts_at' => $conflict->starts_at?->toDateTimeString(),
                    'cancelled_at' => $conflict->cancelled_at?->toDateTimeString(),
                    'admin_id' => $conflict->admin_id,
                ];
                $conflict->update([
                    'cancelled_at' => now(),
                    'cancelled_by' => $actor?->id,
                    'reason' => 'Penetapan digantikan oleh jabatan '.$position->name.'.',
                ]);
                $this->syncLegacyRole($conflict->admin, now());
                $this->activityLogger->record('position.future_appointment.replaced', $conflict, $before, [
                    'starts_at' => $conflict->starts_at?->toDateTimeString(),
                    'cancelled_at' => $conflict->cancelled_at?->toDateTimeString(),
                    'admin_id' => $conflict->admin_id,
                ], ['replacement_admin_id' => $subject->id]);
            }

            $assignment = PositionAssignment::query()->create([
                'position_id' => $position->id,
                'admin_id' => $subject->id,
                'starts_at' => $startsAt,
                'appointed_by' => $actor?->id,
                'reason' => $reason,
            ]);

            $this->syncLegacyRole($subject, now());
            $this->activityLogger->record('position.appointed', $assignment, null, [
                'position' => $position->slug,
                'admin_id' => $subject->id,
                'starts_at' => $startsAt->toDateTimeString(),
            ], ['reason' => $reason]);

            return $assignment->load(['position.role', 'admin']);
        });
    }

    public function end(PositionAssignment $assignment, Admin $actor, ?string $reason = null): PositionAssignment
    {
        return DB::transaction(function () use ($assignment, $actor, $reason) {
            Position::query()->whereKey($assignment->position_id)->lockForUpdate()->firstOrFail();
            $assignment = PositionAssignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $now = now();

            if ($assignment->cancelled_at || ($assignment->ends_at && $assignment->ends_at <= $now)) {
                throw ValidationException::withMessages(['assignment' => 'Penetapan jabatan ini sudah berakhir.']);
            }

            if ($assignment->starts_at > $now) {
                $assignment->update(['cancelled_at' => $now, 'cancelled_by' => $actor->id]);
            } else {
                $assignment->update([
                    'ends_at' => $now,
                    'ended_by' => $actor->id,
                    'reason' => $reason ?: $assignment->reason,
                ]);
            }

            $subject = $assignment->admin;
            $this->syncLegacyRole($subject, $now);
            $this->activityLogger->record('position.ended', $assignment, [
                'ends_at' => null,
                'cancelled_at' => null,
            ], [
                'ends_at' => $assignment->ends_at?->toDateTimeString(),
                'cancelled_at' => $assignment->cancelled_at?->toDateTimeString(),
            ], ['reason' => $reason]);

            return $assignment->load(['position.role', 'admin']);
        });
    }

    public function ensureNoOverlap(Position $position, Carbon $startsAt, ?Carbon $endsAt, ?int $exceptId = null): void
    {
        $conflict = PositionAssignment::query()
            ->where('position_id', $position->id)
            ->whereNull('cancelled_at')
            ->when($exceptId, fn ($query) => $query->where('id', '<>', $exceptId))
            ->where('starts_at', '<', $endsAt ?? '9999-12-31 23:59:59')
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $startsAt))
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'position_id' => 'Tanggal jabatan bertumpang tindih dengan penetapan yang sudah ada.',
            ]);
        }
    }

    public function syncLegacyRole(Admin $admin, ?Carbon $at = null): void
    {
        $at ??= now();
        $assignment = PositionAssignment::query()
            ->where('admin_id', $admin->id)
            ->whereNull('cancelled_at')
            ->where('starts_at', '<=', $at)
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $at))
            ->orderByRaw("CASE positions.slug WHEN 'kepala_sekolah' THEN 0 ELSE 1 END")
            ->join('positions', 'position_assignments.position_id', '=', 'positions.id')
            ->select('position_assignments.*')
            ->first();

        $assignment?->load('position');

        $role = match ($assignment?->position?->slug) {
            'kepala_sekolah' => 'kepala_sekolah',
            'wakil_kurikulum' => 'wakil_kurikulum',
            default => 'pengelola',
        };

        if ($admin->role !== $role) {
            $admin->forceFill(['role' => $role])->save();
        }
    }
}
