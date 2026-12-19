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
        Schema::table('jadwal_labs', function (Blueprint $table) {
            $table->foreign(['nidn_dosen'], 'fk_jadwal_dosen_nidn')->references(['nidn'])->on('dosens')->onUpdate('cascade')->onDelete('set null');
            $table->foreign(['id_matkul'])->references(['id'])->on('mata_kuliahs')->onUpdate('restrict')->onDelete('cascade');
            $table->foreign(['id_ruangan'])->references(['id'])->on('ruangans')->onUpdate('restrict')->onDelete('cascade');
            $table->foreign(['id_kelas'], 'kelas_id_kelas_foreign')->references(['id'])->on('kelas')->onUpdate('restrict')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jadwal_labs', function (Blueprint $table) {
            $table->dropForeign('fk_jadwal_dosen_nidn');
            $table->dropForeign('jadwal_labs_id_matkul_foreign');
            $table->dropForeign('jadwal_labs_id_ruangan_foreign');
            $table->dropForeign('kelas_id_kelas_foreign');
        });
    }
};
