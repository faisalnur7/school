<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Admin-editable lists that feed BANBEIS student fields. */
    private const TABLES = [
        'ethnic_groups',
        'disability_types',
        'shifts',
        'versions',
        'stipend_programmes',
        'dropout_reasons',
        'income_ranges',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('bn_name', 150);
                $table->unsignedInteger('sort_order')->default(0);
                // Inactive items stay valid on old records but drop out of dropdowns.
                $table->string('status', 10)->default('active');
                $table->timestamps();

                $table->unique('name');
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLES) as $name) {
            Schema::dropIfExists($name);
        }
    }
};
