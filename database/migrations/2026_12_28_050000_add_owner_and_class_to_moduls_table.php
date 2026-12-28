<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('moduls', function (Blueprint $table): void {
            $table->string('nidn_dosen')->nullable();
            $table->foreignId('id_kelas')->nullable()->constrained('kelas')->restrictOnDelete();
            $table->foreign('nidn_dosen')->references('nidn')->on('dosens')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('moduls', function (Blueprint $table): void {
            $table->dropForeign(['nidn_dosen']);
            $table->dropForeign(['id_kelas']);
            $table->dropColumn(['nidn_dosen', 'id_kelas']);
        });
    }
};
