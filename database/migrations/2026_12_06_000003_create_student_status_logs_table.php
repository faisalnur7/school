<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per checkout (transfer, dropout, ...) or restore. The enrolment row only
        // holds its latest state, and a restore wipes checkout_date; this keeps the history,
        // so reports for an earlier date still count a student who later came back.
        Schema::create('student_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_academic_information_id')->constrained('student_academic_information')->cascadeOnDelete();
            $table->string('action', 20); // checkout | restore
            $table->string('status', 20); // transferred, graduated, withdrawn, expelled, dropout (status left with)
            $table->date('effective_date');
            $table->date('last_attended_date')->nullable();
            $table->text('reason')->nullable();
            $table->json('fee_ids')->nullable(); // fees a dropout switched off, switched back on by restore
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['action', 'status', 'effective_date'], 'status_logs_action_status_date_index');
        });

        $now = now();
        DB::table('student_academic_information')
            ->where('is_current', false)
            ->whereIn('academic_status', ['transferred', 'graduated', 'withdrawn', 'expelled'])
            ->whereNotNull('checkout_date')
            ->orderBy('id')
            ->each(function ($record) use ($now) {
                DB::table('student_status_logs')->insert([
                    'student_id' => $record->student_id,
                    'student_academic_information_id' => $record->id,
                    'action' => 'checkout',
                    'status' => $record->academic_status,
                    'effective_date' => $record->checkout_date,
                    'reason' => $record->notes,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_status_logs');
    }
};
