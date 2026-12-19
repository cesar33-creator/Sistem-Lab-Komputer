<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ruangan extends Model
{
    public function jadwalLabs()
    {
        return $this->hasMany(JadwalLab::class, 'id_ruangan');
    }
}
