<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Lunar\Base\Traits\LogsActivity;

class ShippingMethod extends Model
{
    use LogsActivity;

    protected $table = 'shopdock_shipping_methods';

    protected $fillable = [
        'handle',
        'name',
        'description',
        'price',
        'is_active',
        'position',
    ];

    protected $casts = [
        'name' => 'array',
        'description' => 'array',
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function paymentMethods(): BelongsToMany
    {
        return $this->belongsToMany(
            PaymentMethod::class,
            'shopdock_payment_method_shipping_method',
            'shipping_method_id',
            'payment_method_id'
        )->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function label(?string $locale = null): string
    {
        return $this->translated('name', $locale);
    }

    public function descriptionText(?string $locale = null): ?string
    {
        $value = $this->translated('description', $locale);

        return filled($value) ? $value : null;
    }

    protected function translated(string $attribute, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        $values = (array) ($this->getAttribute($attribute) ?? []);

        return (string) ($values[$locale]
            ?? $values['cs']
            ?? $values['en']
            ?? reset($values)
            ?? '');
    }
}
