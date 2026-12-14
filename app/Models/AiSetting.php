<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The school's AI settings: one row, edited on Settings / AI Model Settings. */
class AiSetting extends Model
{
    protected $fillable = ['scan_models'];

    protected $casts = ['scan_models' => 'array'];

    public static function current(): self
    {
        return static::firstOrNew(['id' => 1]);
    }

    /**
     * The models chosen for reading documents, in the order they are tried (the one in .env is tried after them).
     * A saved model that is no longer offered (see services.gemini.models) is left out.
     *
     * @return list<string>
     */
    public static function scanModels(): array
    {
        $offered = config('services.gemini.models', []);

        return collect(static::current()->scan_models ?? [])
            ->filter(fn ($model) => is_string($model) && array_key_exists($model, $offered))
            ->unique()
            ->values()
            ->all();
    }
}
