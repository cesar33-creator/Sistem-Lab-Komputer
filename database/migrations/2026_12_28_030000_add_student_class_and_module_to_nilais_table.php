<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nilais', function (Blueprint $table) {
            $table->string('nim')->nullable();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('id_matkul')->nullable();
            $table->decimal('nilai_modul', 5, 2)->nullable();
            $table->foreign('nim')->references('nim')->on('mahasiswas')->cascadeOnDelete();
            $table->foreign('id_kelas')->references('id')->on('kelas')->restrictOnDelete();
            $table->foreign('id_matkul')->references('id')->on('mata_kuliahs')->restrictOnDelete();
            $table->unique(['nim', 'id_kelas', 'id_matkul'], 'nilais_student_class_course_unique');
        });
    }

    public function down(): void
    {
        Schema::table('nilais', function (Blueprint $table) {
            $table->dropUnique('nilais_student_class_course_unique');
            $table->dropForeign(['nim']);
            $table->dropForeign(['id_kelas']);
            $table->dropForeign(['id_matkul']);
            $table->dropColumn(['nim', 'id_kelas', 'id_matkul', 'nilai_modul']);
        });
    }
};
