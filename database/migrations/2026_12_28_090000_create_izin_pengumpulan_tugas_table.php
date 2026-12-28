<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('izin_pengumpulan_tugas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('id_tugas')->constrained('tugas')->cascadeOnDelete();
            $table->string('nim');
            $table->foreign('nim')->references('nim')->on('mahasiswas')->cascadeOnDelete();
            $table->unique(['id_tugas', 'nim']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('izin_pengumpulan_tugas');
    }
};
