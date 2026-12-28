<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalLab extends Model
{
    protected $table = 'jadwal_labs'; // sesuaikan nama tabel aslinya

    protected $guarded = [];

    public function mataKuliah()
    {
        return $this->belongsTo(MataKuliah::class, 'id_matkul', 'id'); // ganti 'id' jika PK-nya berbeda
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas');
    }

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id'); // ganti 'id' jika PK-nya berbeda
    }

    // Tabel jadwal_lab tidak punya id_dosen. Kalau dosen ada di tabel kelas, aktifkan ini
    // dan sesuaikan nama model/kolomnya:
    //
    // public function kelas()
    // {
    //     return $this->belongsTo(Kelas::class, 'id_kelas', 'id');
    // }
    //
    public function dosen()
    {
        return $this->belongsTo(Dosen::class, 'nidn_dosen', 'nidn');
    }
}
