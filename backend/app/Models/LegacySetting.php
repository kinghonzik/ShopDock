<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Lunar\Base\Traits\LogsActivity;

class LegacySetting extends Model
{
    use LogsActivity;

    public const KEY_STORE_MODE = 'storeMode';

    public const KEY_NEW_ORDERS_ALLOWED = 'newOrdersAllowed';

    public const KEY_CATALOG_SOURCE = 'catalogSource';

    public const MODE_CATALOG = 'catalog';

    public const MODE_SHOP = 'shop';

    public const SOURCE_STATIC = 'static';

    public const SOURCE_LIVE = 'live';

    protected $table = 'legacy_settings';

    protected $fillable = [
        'key',
        'value_type',
        'value_text',
        'value_json',
    ];

    protected $casts = [
        'value_json' => 'array',
    ];

    public static function currentStoreMode(): string
    {
        $mode = static::getValue(static::KEY_STORE_MODE);

        if (in_array($mode, [static::MODE_CATALOG, static::MODE_SHOP], true)) {
            return $mode;
        }

        $newOrdersAllowed = static::getValue(static::KEY_NEW_ORDERS_ALLOWED);

        return $newOrdersAllowed === false
            ? static::MODE_CATALOG
            : static::MODE_SHOP;
    }

    public static function setStoreMode(string $mode): void
    {
        if (! in_array($mode, [static::MODE_CATALOG, static::MODE_SHOP], true)) {
            return;
        }

        static::putValue(static::KEY_STORE_MODE, $mode);
        static::putValue(static::KEY_NEW_ORDERS_ALLOWED, $mode === static::MODE_SHOP);
    }

    public static function currentCatalogSource(): string
    {
        $source = static::getValue(static::KEY_CATALOG_SOURCE);

        return in_array($source, [static::SOURCE_STATIC, static::SOURCE_LIVE], true)
            ? $source
            : static::SOURCE_LIVE;
    }

    public static function setCatalogSource(string $source): void
    {
        if (! in_array($source, [static::SOURCE_STATIC, static::SOURCE_LIVE], true)) {
            return;
        }

        static::putValue(static::KEY_CATALOG_SOURCE, $source);
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::query()->where('key', $key)->first();

        if (! $row) {
            return $default;
        }

        return match ($row->value_type) {
            'json' => $row->value_json,
            'boolean' => filter_var($row->value_text, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
            'number' => is_numeric($row->value_text) ? $row->value_text + 0 : null,
            default => $row->value_text,
        };
    }

    public static function putValue(string $key, mixed $value): self
    {
        [$valueType, $valueText, $valueJson] = static::normalizeValue($value);

        return static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value_type' => $valueType,
                'value_text' => $valueText,
                'value_json' => $valueJson,
            ],
        );
    }

    protected static function normalizeValue(mixed $value): array
    {
        if (is_bool($value)) {
            return ['boolean', $value ? '1' : '0', null];
        }

        if (is_int($value) || is_float($value)) {
            return ['number', (string) $value, null];
        }

        if (is_array($value)) {
            return ['json', null, $value];
        }

        return ['text', $value !== null ? (string) $value : null, null];
    }
}
