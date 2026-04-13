<?php

namespace App\Support\ShopDock;

use App\Models\MailTemplate;

class MailTemplateResolver
{
    /**
     * @param  array<string, mixed>  $tokens
     * @return array{
     *     key:string,
     *     label:string,
     *     subject:string,
     *     heading:string,
     *     intro:string,
     *     body:string,
     *     footer:string,
     *     action_label:string
     * }
     */
    public function resolve(string $key, array $tokens = [], ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        $template = MailTemplate::query()->active()->firstWhere('key', $key);
        $fallback = collect(DefaultMailTemplateCatalog::templates())->firstWhere('key', $key) ?? [];

        return [
            'key' => $key,
            'label' => $this->replaceTokens(
                $template?->translated('label', $locale) ?: $this->translateArray(data_get($fallback, 'label', []), $locale),
                $tokens
            ),
            'subject' => $this->replaceTokens(
                $template?->translated('subject', $locale) ?: $this->translateArray(data_get($fallback, 'subject', []), $locale),
                $tokens
            ),
            'heading' => $this->replaceTokens(
                $template?->translated('heading', $locale) ?: $this->translateArray(data_get($fallback, 'heading', []), $locale),
                $tokens
            ),
            'intro' => $this->replaceTokens(
                $template?->translated('intro', $locale) ?: $this->translateArray(data_get($fallback, 'intro', []), $locale),
                $tokens
            ),
            'body' => $this->replaceTokens(
                $template?->translated('body', $locale) ?: $this->translateArray(data_get($fallback, 'body', []), $locale),
                $tokens
            ),
            'footer' => $this->replaceTokens(
                $template?->translated('footer', $locale) ?: $this->translateArray(data_get($fallback, 'footer', []), $locale),
                $tokens
            ),
            'action_label' => $this->replaceTokens(
                $template?->translated('action_label', $locale) ?: $this->translateArray(data_get($fallback, 'action_label', []), $locale),
                $tokens
            ),
        ];
    }

    /**
     * @param  array<string, string>|null  $values
     */
    protected function translateArray(?array $values, string $locale): string
    {
        $values ??= [];

        return (string) ($values[$locale]
            ?? $values['cs']
            ?? $values['en']
            ?? reset($values)
            ?? '');
    }

    /**
     * @param  array<string, mixed>  $tokens
     */
    protected function replaceTokens(string $value, array $tokens): string
    {
        if ($value === '' || $tokens === []) {
            return $value;
        }

        $replacements = [];

        foreach ($tokens as $key => $tokenValue) {
            $replacements[':'.$key] = (string) $tokenValue;
        }

        return strtr($value, $replacements);
    }
}
