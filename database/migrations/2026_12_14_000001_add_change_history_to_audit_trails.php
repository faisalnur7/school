<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_trails', function (Blueprint $table) {
            $table->string('event', 10)->nullable()->after('action_name')->index();
            $table->string('module')->nullable()->after('event')->index();
        });

        Schema::create('audit_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_trail_id')->constrained()->cascadeOnDelete();
            $table->string('event', 10);
            $table->string('model_type');
            $table->string('model_id')->nullable();
            $table->string('record_label')->nullable();
            $table->string('module');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->index(['model_type', 'model_id']);
            $table->index('module');
        });

        // Existing entries keep their text; only the new filter columns are filled in.
        foreach (['Created' => 'created', 'Updated' => 'updated'] as $verb => $event) {
            DB::table('audit_trails')->where('action_name', 'like', $verb.' %')->orderBy('id')
                ->each(fn ($row) => DB::table('audit_trails')->where('id', $row->id)->update([
                    'event' => $event,
                    'module' => substr($row->action_name, strlen($verb) + 1),
                ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_changes');

        Schema::table('audit_trails', function (Blueprint $table) {
            $table->dropIndex(['event']);
            $table->dropIndex(['module']);
            $table->dropColumn(['event', 'module']);
        });
    }
};
