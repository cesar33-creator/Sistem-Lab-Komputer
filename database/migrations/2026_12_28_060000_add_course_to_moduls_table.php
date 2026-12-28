<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('moduls', function (Blueprint $table): void {
            $table->foreignId('id_matkul')->nullable()->constrained('mata_kuliahs')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('moduls', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('id_matkul');
        });
    }
};
