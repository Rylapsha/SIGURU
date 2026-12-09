<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
        return self::roleLabelFor(session('admin_role'));
    }

    protected $table = 'admins';

    protected $fillable = [
        'username',
        'password',
        'role',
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
        return self::roleLabelFor($this->role);
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class, 'nip', 'nip');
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
