<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('admission_no', 50)->nullable()->unique();
            $table->date('admission_date')->nullable();
            $table->string('nationality', 100)->default('Bangladeshi');
            $table->boolean('is_ethnic_minority')->default(false);
            $table->foreignId('ethnic_group_id')->nullable()->constrained('ethnic_groups')->nullOnDelete();
            // Replaces the free-text annual_income, which is kept for old records.
            $table->foreignId('monthly_income_range_id')->nullable()->constrained('income_ranges')->nullOnDelete();
            $table->string('present_union_ward', 150)->nullable();
            $table->string('present_village', 150)->nullable();
            $table->string('permanent_union_ward', 150)->nullable();
            $table->string('permanent_village', 150)->nullable();
        });

        // Types for students whose `disable` flag is Yes.
        Schema::create('student_disability_type', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('disability_type_id')->constrained('disability_types')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'disability_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_disability_type');

        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['ethnic_group_id']);
            $table->dropForeign(['monthly_income_range_id']);
            $table->dropUnique(['admission_no']);
            $table->dropColumn([
                'admission_no', 'admission_date', 'nationality', 'is_ethnic_minority', 'ethnic_group_id',
                'monthly_income_range_id', 'present_union_ward', 'present_village', 'permanent_union_ward', 'permanent_village',
            ]);
        });
    }
};
