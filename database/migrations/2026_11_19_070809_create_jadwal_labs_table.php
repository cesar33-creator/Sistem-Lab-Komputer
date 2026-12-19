<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jadwal_labs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('id_kelas')->index('kelas_id_kelas_foreign');
            $table->string('nama_kelas');
            $table->unsignedBigInteger('id_matkul')->index('jadwal_labs_id_matkul_foreign');
            $table->unsignedBigInteger('id_ruangan')->index('jadwal_labs_id_ruangan_foreign');
            $table->string('nidn_dosen', 20)->nullable()->index('fk_jadwal_dosen_nidn');
            $table->string('hari');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_labs');
    }
};
