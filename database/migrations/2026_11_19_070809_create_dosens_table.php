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
        Schema::create('dosens', function (Blueprint $table) {
            $table->string('nidn')->primary();
            $table->string('nama_dosen');
            $table->string('gelar')->nullable();
            $table->string('email')->unique();
            $table->string('no_hp')->nullable();
            $table->string('bidang_keahlian')->nullable();
            $table->unsignedBigInteger('id_prodi')->index('dosens_id_prodi_foreign');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dosens');
    }
};
