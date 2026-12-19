<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    protected $table = 'absensis';

    protected $fillable = [
        'nim',
        'id_pertemuan',
        'status_kehadiran',
        'progres',
    ];

    protected static function booted(): void
    {
        static::saving(function (Absensi $absensi) {
            $status = strtolower((string) ($absensi->status ?? ''));

            if ($status === 'hadir') {
                $absensi->progres = 10;
            } elseif (in_array($status, ['sakit', 'izin', 'alfa', 'alpha'], true)) {
                $absensi->progres = 0;
            }
        });
    }

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class, 'nim', 'nim');
    }
}