<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Students sitting a public exam (JSC, JDC, SSC, Dakhil) in a session, for BANBEIS Report 11.
    public function up(): void
    {
        Schema::create('public_exam_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->string('exam', 20);
            $table->foreignId('group_id')->nullable()->constrained('groups')->nullOnDelete();
            $table->string('registration_no', 50)->nullable();
            $table->string('exam_roll', 50)->nullable();
            $table->boolean('is_registered')->default(false);
            $table->boolean('has_appeared')->default(false);
            $table->string('result_status', 20)->nullable();
            $table->decimal('gpa', 3, 2)->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'academic_session_id', 'exam'], 'public_exam_candidate_unique');
            $table->index(['academic_session_id', 'exam']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_exam_candidates');
    }
};
