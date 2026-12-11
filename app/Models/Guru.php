<?php

namespace App\Models;

use App\Support\DisplayName;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Guru extends Authenticatable
{
    use Notifiable;

    protected $table = 'gurus';

    protected $fillable = [
        'nip',
        'tanggal_lahir',
        'nama_lengkap',
        'golongan',
        'mata_pelajaran',
        'password',
        'foto',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'tanggal_lahir' => 'date',
        ];
    }

    public function activation(): HasOne
    {
        return $this->hasOne(GuruActivation::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(UserAssignment::class);
    }

    public function getRoleLabelAttribute(): string
    {
        return 'Guru';
    }

    public function getNamaTanpaGelarAttribute(): string
    {
        return DisplayName::withoutTitles($this->nama_lengkap);
    }
}
