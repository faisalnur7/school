<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_form_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_exam_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
            // Numbered per session: FS-27-0001, FS-27-0002, ...
            $table->unsignedInteger('sequence');
            $table->string('form_number', 30)->unique();
            $table->string('buyer_name')->nullable();
            $table->string('buyer_phone', 30)->nullable();
            $table->decimal('gross_amount', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('amount', 10, 2);
            $table->foreignId('income_id')->nullable()->constrained('incomes')->nullOnDelete();
            $table->foreignId('sold_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sold_at');
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();

            $table->unique(['academic_session_id', 'sequence'], 'form_sales_session_sequence_unique');
            $table->index(['academic_session_id', 'school_class_id', 'cancelled_at'], 'form_sales_session_class_cancelled_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_form_sales');
    }
};
