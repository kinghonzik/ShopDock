<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Lunar\Base\Traits\LogsActivity;
use Lunar\Models\Product;

class Badge extends Model
{
    use LogsActivity;

    protected $table = 'shopdock_badges';

    protected $fillable = [
        'handle',
        'name',
        'is_public',
        'position',
    ];

    protected $casts = [
        'name' => 'array',
        'is_public' => 'boolean',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'shopdock_badge_product',
            'badge_id',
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
