<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Dosen extends Authenticatable implements FilamentUser, HasAvatar, HasName
{
    use HasFactory, Notifiable;

    protected $table = 'dosens';

    protected $primaryKey = 'nidn';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'nidn',
        'nama_dosen',
        'email',
        'no_hp',
        'bidang_keahlian',
        'id_prodi',
        'foto',
        'status',
    ];

    protected $hidden = [
        'remember_token',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'dosen';
    }

    public function getFilamentName(): string
    {
        return (string) ($this->nama_dosen ?? $this->nidn);
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return filled($this->foto) ? route('dosen.foto') : null;
    }

    public function getRememberTokenName(): ?string
    {
        return null;
    }

    public function getAuthPassword(): string
    {
        return (string) ($this->attributes['password'] ?? '');
    }

    public function programStudi()
    {
        return $this->belongsTo(ProgramStudi::class, 'id_prodi');
    }
}