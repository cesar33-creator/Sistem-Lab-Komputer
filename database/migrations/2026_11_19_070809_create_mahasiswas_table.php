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
        Schema::create('mahasiswas', function (Blueprint $table) {
            $table->string('nim')->primary();
            $table->string('nama_lengkap');
            $table->string('email')->unique();
            $table->string('no_hp')->nullable();
            $table->year('angkatan');
            $table->integer('semester');
            $table->unsignedBigInteger('id_prodi')->index('mahasiswas_id_prodi_foreign');
            $table->unsignedBigInteger('id_kelas')->nullable()->index('mahasiswas_id_kelas_foreign');
            $table->string('nidn_wali')->nullable()->index('mahasiswas_nidn_wali_foreign');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mahasiswas');
    }
};
