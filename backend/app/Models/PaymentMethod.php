<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Lunar\Base\Traits\LogsActivity;

class PaymentMethod extends Model
{
    use LogsActivity;

    protected $table = 'shopdock_payment_methods';

    protected $fillable = [
        'handle',
        'name',
        'description',
        'instructions',
        'price',
        'is_active',
        'position',
    ];

    protected $casts = [
        'name' => 'array',
        'description' => 'array',
        'instructions' => 'array',
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function shippingMethods(): BelongsToMany
    {
        return $this->belongsToMany(
            ShippingMethod::class,
            'shopdock_payment_method_shipping_method',
            'payment_method_id',
            'shipping_method_id'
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

    public function instructionsText(?string $locale = null): ?string
    {
        $value = $this->translated('instructions', $locale);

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
