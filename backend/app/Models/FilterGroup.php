<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Lunar\Base\Traits\LogsActivity;

class FilterGroup extends Model
{
    use LogsActivity;

    public const SELECTION_SINGLE = 'single';

    public const SELECTION_MULTIPLE = 'multiple';

    protected $table = 'shopdock_filter_groups';

    protected $fillable = [
        'handle',
        'name',
        'selection_mode',
        'is_public',
        'position',
    ];

    protected $casts = [
        'name' => 'array',
        'is_public' => 'boolean',
    ];

    public function values(): HasMany
    {
        return $this->hasMany(FilterValue::class, 'filter_group_id')
            ->orderBy('position')
            ->orderBy('id');
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    public function label(?string $locale = null): string
    {
        return $this->translated('name', $locale);
    }

    /**
     * @return array<string, string>
     */
    public static function selectionModeOptions(): array
    {
        return [
            self::SELECTION_SINGLE => __('shopdock.admin.filters.selection_modes.single'),
            self::SELECTION_MULTIPLE => __('shopdock.admin.filters.selection_modes.multiple'),
        ];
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
