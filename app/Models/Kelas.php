<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    protected $fillable = ['nama_kelas', 'id_prodi'];

    public function getLabelWithProgramStudi(): string
    {
        return $this->nama_kelas . ' - ' . ($this->programStudi?->nama_prodi ?? '-');
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class, 'id_prodi');
    }

    public function mahasiswas(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'id_kelas');
    }

    public function jadwalLabs(): HasMany
    {
        return $this->hasMany(JadwalLab::class, 'id_kelas');
    }
}
