<?php

namespace App\Lunar\Forms\Components;

use Lunar\Admin\Support\Forms\Components\TranslatedRichEditor;
use Lunar\Admin\Support\Forms\Components\TranslatedText as BaseTranslatedText;

class TranslatedTextarea extends BaseTranslatedText
{
    protected int $textareaRows = 4;

    public function rows(int $rows): static
    {
        $this->textareaRows = max(2, $rows);

        return $this;
    }

    public function prepareChildComponents()
    {
        $this->components = collect(
            $this->getLanguages()->map(fn ($lang) => $this->getOptionRichtext()
                ? $this->getTranslatedRichEditorComponent($lang->code)
                : $this->getTranslatedTextareaComponent($lang->code))
        );
    }

    protected function getTranslatedTextareaComponent(string $langCode): TranslatedTextareaInput
    {
        $component = TranslatedTextareaInput::make($langCode)
            ->statePath($langCode)
            ->rows($this->textareaRows);

        return $this->prepareTranslatedTextareaComponent($component);
    }

    protected function prepareTranslatedTextareaComponent(TranslatedTextareaInput|TranslatedRichEditor $component): TranslatedTextareaInput|TranslatedRichEditor
    {
        $component
            ->regex($this->regexPattern)
            ->minLength($this->minLength)
            ->maxLength($this->maxLength);

        if (! empty($this->extraInputAttributes)) {
            $component->extraInputAttributes($this->extraInputAttributes, $this->mergeExtraInputAttributes);
        }

        return $component;
    }
}
