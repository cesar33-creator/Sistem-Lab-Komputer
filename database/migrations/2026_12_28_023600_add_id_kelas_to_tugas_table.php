<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tugas', function (Blueprint $table) {
            $table->unsignedBigInteger('id_kelas')->nullable()->after('id_matkul');
            $table->string('nidn_dosen')->nullable()->after('id_kelas');
            $table->foreign('id_kelas')
                ->references('id')
                ->on('kelas')
                ->restrictOnDelete();
            $table->foreign('nidn_dosen')
                ->references('nidn')
                ->on('dosens')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tugas', function (Blueprint $table) {
            $table->dropForeign(['nidn_dosen']);
            $table->dropForeign(['id_kelas']);
            $table->dropColumn('nidn_dosen');
            $table->dropColumn('id_kelas');
        });
    }
};
