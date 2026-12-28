<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IzinPengumpulanTugas extends Model
{
    protected $table = 'izin_pengumpulan_tugas';

    protected $fillable = ['id_tugas', 'nim'];

    public function tugas(): BelongsTo
    {
        return $this->belongsTo(Tugas::class, 'id_tugas');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'nim', 'nim');
    }
}
