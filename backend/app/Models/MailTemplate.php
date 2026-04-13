<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Lunar\Base\Traits\LogsActivity;

class MailTemplate extends Model
{
    use LogsActivity;

    protected $table = 'shopdock_mail_templates';

    protected $fillable = [
        'key',
        'label',
        'subject',
        'heading',
        'intro',
        'body',
        'footer',
        'action_label',
        'position',
        'is_active',
    ];

    protected $casts = [
        'label' => 'array',
        'subject' => 'array',
        'heading' => 'array',
        'intro' => 'array',
        'body' => 'array',
        'footer' => 'array',
        'action_label' => 'array',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function translated(string $attribute, ?string $locale = null): string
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
