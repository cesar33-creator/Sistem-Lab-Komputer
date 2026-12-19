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
        Schema::create('pengumpulan_tugas', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('id_tugas')->index('pengumpulan_tugas_id_tugas_foreign');
            $table->string('nim')->index('pengumpulan_tugas_nim_foreign');
            $table->dateTime('tanggal_kumpul');
            $table->string('file_tugas');
            $table->enum('status_pengumpulan', ['Tepat Waktu', 'Terlambat'])->default('Tepat Waktu');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengumpulan_tugas');
    }
};
