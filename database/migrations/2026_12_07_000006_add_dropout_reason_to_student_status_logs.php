<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_status_logs', function (Blueprint $table) {
            // Chosen from the admin list when a student is marked as a dropout; `reason` stays as an optional note.
            $table->foreignId('dropout_reason_id')->nullable()->after('reason')->constrained('dropout_reasons')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_status_logs', function (Blueprint $table) {
            $table->dropForeign(['dropout_reason_id']);
            $table->dropColumn('dropout_reason_id');
        });
    }
};
