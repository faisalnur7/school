<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stipend and year-end result were typed by hand on the student form and no report reads
 * them any more (the stipend report became the Student Strength Report; the public exam
 * report was removed). Repeater stays: promotion sets it when a student is kept back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_academic_information', function (Blueprint $table) {
            $table->dropForeign(['stipend_programme_id']);
        });
        Schema::table('student_academic_information', function (Blueprint $table) {
            $table->dropColumn(['is_stipend_holder', 'stipend_programme_id', 'result_gpa', 'result_status']);
        });
        Schema::dropIfExists('stipend_programmes');
    }

    public function down(): void
    {
        Schema::create('stipend_programmes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('bn_name', 150);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 10)->default('active');
            $table->timestamps();

            $table->unique('name');
        });
        Schema::table('student_academic_information', function (Blueprint $table) {
            $table->boolean('is_stipend_holder')->default(false);
            $table->foreignId('stipend_programme_id')->nullable()->constrained('stipend_programmes')->nullOnDelete();
            $table->decimal('result_gpa', 3, 2)->nullable();
            $table->string('result_status', 10)->nullable();
        });
    }
};
