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
        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->foreign(['id_kelas'])->references(['id'])->on('kelas')->onUpdate('restrict')->onDelete('set null');
            $table->foreign(['id_prodi'])->references(['id'])->on('program_studis')->onUpdate('restrict')->onDelete('cascade');
            $table->foreign(['nidn_wali'])->references(['nidn'])->on('dosens')->onUpdate('restrict')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->dropForeign('mahasiswas_id_kelas_foreign');
            $table->dropForeign('mahasiswas_id_prodi_foreign');
            $table->dropForeign('mahasiswas_nidn_wali_foreign');
        });
    }
};
