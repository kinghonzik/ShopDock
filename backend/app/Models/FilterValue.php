<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Lunar\Base\Traits\LogsActivity;
use Lunar\Models\Product;

class FilterValue extends Model
{
    use LogsActivity;

    protected $table = 'shopdock_filter_values';

    protected $fillable = [
        'filter_group_id',
        'handle',
        'name',
        'is_public',
        'position',
    ];

    protected $casts = [
        'name' => 'array',
        'is_public' => 'boolean',
    ];

    public function filterGroup(): BelongsTo
    {
        return $this->belongsTo(FilterGroup::class, 'filter_group_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'shopdock_filter_value_product',
            'filter_value_id',
            'product_id'
        )->withTimestamps();
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        $values = (array) ($this->name ?? []);

        return (string) ($values[$locale]
            ?? $values['cs']
            ?? $values['en']
            ?? reset($values)
            ?? '');
    }
}
