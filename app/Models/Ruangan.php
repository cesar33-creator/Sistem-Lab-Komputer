<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ruangan extends Model
{
    protected $fillable = ['nama_ruangan', 'kapasitas'];

    public function jadwalLabs()
    {
        return $this->hasMany(JadwalLab::class, 'id_ruangan');
    }
}
