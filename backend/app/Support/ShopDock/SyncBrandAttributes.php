<?php

namespace App\Support\ShopDock;

use Lunar\FieldTypes\TranslatedText;
use Lunar\Models\Attribute;
use Lunar\Models\AttributeGroup;
use Lunar\Models\Brand;

class SyncBrandAttributes
{
    /**
     * @return array{attributes:int}
     */
    public function handle(): array
    {
        $group = AttributeGroup::query()->firstOrCreate(
            [
                'attributable_type' => Brand::morphName(),
                'handle' => 'content',
            ],
            [
                'name' => [
                    'en' => 'Content',
                    'cs' => 'Obsah znacky',
                ],
                'position' => 1,
            ]
        );

        $group->forceFill([
            'name' => [
                'en' => 'Content',
                'cs' => 'Obsah znacky',
            ],
            'position' => 1,
        ])->save();

        $attributes = [
            [
                'handle' => 'short_description',
                'position' => 1,
                'name' => [
                    'en' => 'Short Description',
                    'cs' => 'Kratky popis',
                ],
                'configuration' => [
                    'richtext' => false,
                    'textarea' => true,
                    'rows' => 3,
                ],
            ],
            [
                'handle' => 'description',
                'position' => 2,
                'name' => [
                    'en' => 'Description',
                    'cs' => 'Dlouhy popis',
                ],
                'configuration' => [
                    'richtext' => true,
                ],
            ],
        ];

        $attributeIds = [];

        foreach ($attributes as $definition) {
            $attribute = Attribute::query()->firstOrCreate(
                [
                    'attribute_type' => Brand::morphName(),
                    'handle' => $definition['handle'],
                ],
                [
                    'attribute_group_id' => $group->id,
                    'position' => $definition['position'],
                    'name' => $definition['name'],
                    'section' => 'main',
                    'type' => TranslatedText::class,
                    'required' => false,
                    'default_value' => null,
                    'configuration' => $definition['configuration'],
                    'system' => false,
                    'description' => [
                        'en' => '',
                        'cs' => '',
                    ],
                ]
            );

            $attribute->forceFill([
                'attribute_group_id' => $group->id,
                'position' => $definition['position'],
                'name' => $definition['name'],
                'configuration' => $definition['configuration'],
            ])->save();

            $attributeIds[] = $attribute->id;
        }

        return [
            'attributes' => count($attributeIds),
        ];
    }
}
