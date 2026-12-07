<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_academic_information', function (Blueprint $table) {
            $table->boolean('is_repeater')->default(false);
            $table->boolean('is_stipend_holder')->default(false);
            $table->foreignId('stipend_programme_id')->nullable()->constrained('stipend_programmes')->nullOnDelete();
            // Year-end result, entered later.
            $table->decimal('result_gpa', 3, 2)->nullable();
            $table->string('result_status', 10)->nullable(); // passed | failed | absent
        });
    }

    public function down(): void
    {
        Schema::table('student_academic_information', function (Blueprint $table) {
            $table->dropForeign(['stipend_programme_id']);
            $table->dropColumn(['is_repeater', 'is_stipend_holder', 'stipend_programme_id', 'result_gpa', 'result_status']);
        });
    }
};
