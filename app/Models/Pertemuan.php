<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pertemuan extends Model
{
    protected $fillable = [
        'id_jadwal',
        'pertemuan_ke',
        'tanggal',
    ];

    public function jadwalLab(): BelongsTo
    {
        return $this->belongsTo(JadwalLab::class, 'id_jadwal');
    }
}
