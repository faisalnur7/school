<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Base for the admin-editable lists (ethnic groups, shifts, ...): name, Bangla name,
 * sort order and an active/inactive status.
 */
abstract class LookupModel extends Model
{
    public const STATUSES = ['active', 'inactive'];

    protected $fillable = ['name', 'bn_name', 'sort_order', 'status'];

    protected $casts = ['sort_order' => 'integer'];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Active items for a dropdown, plus any ids in $keep (the record's saved value),
     * so an item deactivated later still shows on the records that use it.
     */
    public static function forDropdown(int|array|null $keep = null): Collection
    {
        $keep = array_values(array_filter((array) $keep));

        return static::query()
            ->where(fn (Builder $query) => $query->where('status', 'active')
                ->when($keep, fn (Builder $q) => $q->orWhereIn('id', $keep)))
            ->ordered()
            ->get();
    }

    public function label(): string
    {
        return app()->getLocale() === 'bn' && filled($this->bn_name) ? $this->bn_name : $this->name;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
