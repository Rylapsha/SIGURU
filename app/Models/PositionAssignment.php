<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PositionAssignment extends Model
{
    protected $fillable = [
        'position_id', 'admin_id', 'starts_at', 'ends_at', 'appointed_by', 'ended_by',
        'cancelled_at', 'cancelled_by', 'reason',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function appointedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'appointed_by');
    }

    public function endedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'ended_by');
    }
}
