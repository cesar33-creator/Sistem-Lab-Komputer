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
        Schema::table('absensis', function (Blueprint $table) {
            $table->foreign(['id_pertemuan'])->references(['id'])->on('pertemuans')->onUpdate('restrict')->onDelete('cascade');
            $table->foreign(['nim'])->references(['nim'])->on('mahasiswas')->onUpdate('restrict')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropForeign('absensis_id_pertemuan_foreign');
            $table->dropForeign('absensis_nim_foreign');
        });
    }
};
