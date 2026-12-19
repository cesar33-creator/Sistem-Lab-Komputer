<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pertemuan extends Model
{
    public function jadwalLab(): BelongsTo
    {
        return $this->belongsTo(JadwalLab::class, 'id_jadwal');
    }
}
