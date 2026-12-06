<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // One BANBEIS survey per session: the date students are counted on and the date ages are taken on.
    public function up(): void
    {
        Schema::create('banbeis_surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->unique()->constrained('academic_sessions')->cascadeOnDelete();
            $table->date('reference_date');
            $table->date('age_reference_date');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banbeis_surveys');
    }
};
