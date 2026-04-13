<?php

namespace App\Lunar\FieldTypes;

use App\Lunar\Forms\Components\TranslatedTextarea as TranslatedTextareaComponent;
use Filament\Forms\Components\Component;
use Lunar\Admin\Support\Forms\Components\TranslatedText as TranslatedTextComponent;
use Lunar\Models\Attribute;

class TranslatedText extends \Lunar\Admin\Support\FieldTypes\TranslatedText
{
    public static function getFilamentComponent(Attribute $attribute): Component
    {
        if ((bool) $attribute->configuration->get('textarea')) {
            return TranslatedTextareaComponent::make($attribute->handle)
                ->rows((int) ($attribute->configuration->get('rows') ?: 4))
                ->when(
                    filled($attribute->validation_rules),
                    fn (TranslatedTextareaComponent $component) => $component->rules($attribute->validation_rules)
                )
                ->required((bool) $attribute->required)
                ->helperText($attribute->translate('description'));
        }

        return TranslatedTextComponent::make($attribute->handle)
            ->optionRichtext((bool) $attribute->configuration->get('richtext'))
            ->when(
                filled($attribute->validation_rules),
                fn (TranslatedTextComponent $component) => $component->rules($attribute->validation_rules)
            )
            ->required((bool) $attribute->required)
            ->helperText($attribute->translate('description'));
    }
}
