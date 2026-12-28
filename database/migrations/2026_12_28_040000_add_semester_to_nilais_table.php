<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nilais', function (Blueprint $table) {
            $table->unsignedTinyInteger('semester')->nullable();
            $table->index('nim', 'nilais_nim_lookup_index');
            $table->dropUnique('nilais_student_class_course_unique');
            $table->unique(['nim', 'id_kelas', 'id_matkul', 'semester'], 'nilais_student_class_course_semester_unique');
        });
    }

    public function down(): void
    {
        Schema::table('nilais', function (Blueprint $table) {
            $table->unique(['nim', 'id_kelas', 'id_matkul'], 'nilais_student_class_course_unique');
            $table->dropUnique('nilais_student_class_course_semester_unique');
            $table->dropIndex('nilais_nim_lookup_index');
            $table->dropColumn('semester');
        });
    }
};
