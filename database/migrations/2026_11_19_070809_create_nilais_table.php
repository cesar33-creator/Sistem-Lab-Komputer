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
        Schema::create('nilais', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->decimal('nilai_tugas', 5)->default(0);
            $table->decimal('nilai_uts', 5)->default(0);
            $table->decimal('nilai_uas', 5)->default(0);
            $table->decimal('nilai_akhir', 5)->default(0);
            $table->string('grade', 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nilais');
    }
};
