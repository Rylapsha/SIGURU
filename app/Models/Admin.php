<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Services\AccessControlService;

class Admin extends Model
{
    public const ROLES = [
        'kepala_sekolah',
        'wakil_kurikulum',
    ];

    public static function normalizeRole(?string $role): ?string
    {
        return $role === 'kurikulum' ? 'wakil_kurikulum' : $role;
    }

    public static function roleLabelFor(?string $role): string
    {
        return match (self::normalizeRole($role)) {
            'kepala_sekolah' => 'Kepala Sekolah',
            'wakil_kurikulum' => 'Wakil Kepala Sekolah Bidang Kurikulum',
            default => 'Pengelola Sekolah',
        };
    }

    public static function currentRoleLabel(): string
    {
        return session('admin_role_label', self::roleLabelFor(session('admin_role')));
    }

    protected $table = 'admins';

    protected $fillable = [
        'username',
        'password',
        'role',
        'guru_id',
        'nama_lengkap',
        'nip',
        'tanggal_lahir',
        'golongan',
        'mata_pelajaran',
        'foto',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
        ];
    }

    public function getRoleLabelAttribute(): string
    {
        return app(AccessControlService::class)->roleLabelForAdmin($this);
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class, 'nip', 'nip');
    }

    public function linkedGuru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function resolvedGuru(): ?Guru
    {
        if ($this->guru_id) {
            return $this->linkedGuru;
        }

        return $this->guru()->first();
    }

    public function positionAssignments(): HasMany
    {
        return $this->hasMany(PositionAssignment::class);
    }

    public function getNamaTanpaGelarAttribute(): string
    {
        $nama = trim((string) $this->nama_lengkap);

        if ($nama === '') {
            return $this->role_label;
        }

        $nama = preg_split('/\s*[,;]\s*/u', $nama, 2)[0] ?? $nama;
        $nama = preg_replace('/^(?:(?:Hj|H|Drs|Dra|Dr|Prof|Ir)\.?\s+)/iu', '', $nama) ?? $nama;

        return trim($nama) !== '' ? trim($nama) : $this->role_label;
    }
}
