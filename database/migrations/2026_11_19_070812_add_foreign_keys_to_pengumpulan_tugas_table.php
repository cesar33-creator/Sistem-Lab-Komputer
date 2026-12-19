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
        Schema::table('pengumpulan_tugas', function (Blueprint $table) {
            $table->foreign(['id_tugas'])->references(['id'])->on('tugas')->onUpdate('restrict')->onDelete('cascade');
            $table->foreign(['nim'])->references(['nim'])->on('mahasiswas')->onUpdate('restrict')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengumpulan_tugas', function (Blueprint $table) {
            $table->dropForeign('pengumpulan_tugas_id_tugas_foreign');
            $table->dropForeign('pengumpulan_tugas_nim_foreign');
        });
    }
};
