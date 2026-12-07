<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // A student's shift and version come from their section, so the two can never disagree.
    public function up(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->foreignId('version_id')->nullable()->constrained('versions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropForeign(['shift_id']);
            $table->dropForeign(['version_id']);
            $table->dropColumn(['shift_id', 'version_id']);
        });
    }
};
