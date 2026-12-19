<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Filament\Models\Contracts\HasName;

class Mahasiswa extends Authenticatable implements FilamentUser, HasName
{
    use HasFactory, Notifiable;

    protected $table = 'mahasiswas';

    protected $primaryKey = 'nim';
    public $incrementing = false; // Karena NIM berupa teks/string, bukan angka auto-increment
    protected $keyType = 'string';

    protected $fillable = [
        'nim',
        'nama_lengkap',
        'email',
        'no_hp',
        'angkatan',
        'semester',
        'id_prodi',
        'id_kelas',
        'nidn_wali',
    ];

    protected $hidden = [
        'remember_token',
    ];

    // Relasi ke Program Studi
    public function programStudi()
    {
        return $this->belongsTo(ProgramStudi::class, 'id_prodi');
    }

    // Relasi ke Dosen Wali (berdasarkan kolom nidn_wali)
    public function dosenWali()
    {
        return $this->belongsTo(Dosen::class, 'nidn_wali', 'nidn');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }

    public function absensis()
    {
        return $this->hasMany(Absensi::class, 'nim', 'nim');
    }

    public function getTotalProgresAttribute(): int
    {
        $total = (int) $this->absensis()->sum('progres');
        return max(0, min(100, $total));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'mahasiswa';
    }

    public function getFilamentName(): string
    {
        return (string) ($this->nama_lengkap ?: $this->nim);
    }

    public function getRememberTokenName(): ?string
    {
        return null;
    }

    public function getAuthPassword(): string
    {
        return (string) ($this->attributes['password'] ?? '');
    }

    public function getStatusUjianAttribute(): string
    {
        $records = $this->absensis;
        $progres = $this->total_progres;

        $jumlahSakitIzin = $records->filter(function ($item) {
            return in_array(strtolower((string) ($item->status ?? '')), ['sakit', 'izin'], true);
        })->count();

        // Lolos jika progres >= 75%, atau progres >= 50% dengan catatan sakit/izin (maks. 3x)
        if ($progres >= 75) {
            return 'Layak Ujian';
        }

        if ($progres >= 50 && $jumlahSakitIzin > 0 && $jumlahSakitIzin <= 3) {
            return 'Layak Ujian (Dispensasi Sakit/Izin)';
        }

        return 'Tidak Layak Ujian';
    }
}