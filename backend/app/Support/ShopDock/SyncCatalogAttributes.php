<?php

namespace App\Support\ShopDock;

use Lunar\FieldTypes\TranslatedText;
use Lunar\Models\Attribute;
use Lunar\Models\AttributeGroup;
use Lunar\Models\Product;
use Lunar\Models\ProductType;

class SyncCatalogAttributes
{
    /**
     * @return array{attributes:int,product_types:int}
     */
    public function handle(): array
    {
        $detailsGroup = AttributeGroup::query()->firstOrCreate(
            [
                'attributable_type' => Product::morphName(),
                'handle' => 'details',
            ],
            [
                'name' => [
                    'en' => 'Details',
                    'cs' => 'Detaily',
                ],
                'position' => 1,
            ]
        );

        $detailsGroup->forceFill([
            'name' => [
                'en' => 'Details',
                'cs' => 'Detaily',
            ],
            'position' => 1,
        ])->save();

        $seoGroup = AttributeGroup::query()->firstOrCreate(
            [
                'attributable_type' => Product::morphName(),
                'handle' => 'seo',
            ],
            [
                'name' => [
                    'en' => 'SEO',
                    'cs' => 'SEO',
                ],
                'position' => 2,
            ]
        );

        $seoGroup->forceFill([
            'name' => [
                'en' => 'SEO',
                'cs' => 'SEO',
            ],
            'position' => 2,
        ])->save();

        $attributes = [
            [
                'group_id' => $detailsGroup->id,
                'handle' => 'short_description',
                'position' => 3,
                'name' => [
                    'en' => 'Short Description',
                    'cs' => 'Kratky popis',
                ],
                'configuration' => [
                    'richtext' => true,
                ],
            ],
            [
                'group_id' => $detailsGroup->id,
                'handle' => 'specifications',
                'position' => 4,
                'name' => [
                    'en' => 'Specifications',
                    'cs' => 'Specifikace',
                ],
                'configuration' => [
                    'richtext' => true,
                ],
            ],
            [
                'group_id' => $seoGroup->id,
                'handle' => 'meta_title',
                'position' => 5,
                'name' => [
                    'en' => 'Meta Title',
                    'cs' => 'Meta titulek',
                ],
                'configuration' => [
                    'richtext' => false,
                ],
            ],
            [
                'group_id' => $seoGroup->id,
                'handle' => 'meta_description',
                'position' => 6,
                'name' => [
                    'en' => 'Meta Description',
                    'cs' => 'Meta popis',
                ],
                'configuration' => [
                    'richtext' => false,
                    'textarea' => true,
                    'rows' => 5,
                ],
            ],
        ];

        $attributeIds = [];

        foreach ($attributes as $definition) {
            $attribute = Attribute::query()->firstOrCreate(
                [
                    'attribute_type' => Product::morphName(),
                    'handle' => $definition['handle'],
                ],
                [
                    'attribute_group_id' => $definition['group_id'],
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
                'attribute_group_id' => $definition['group_id'],
                'position' => $definition['position'],
                'name' => $definition['name'],
                'configuration' => $definition['configuration'],
            ])->save();

            $attributeIds[] = $attribute->id;
        }

        ProductType::query()
            ->get()
            ->each(fn (ProductType $productType) => $productType->mappedAttributes()->syncWithoutDetaching($attributeIds));

        return [
            'attributes' => count($attributeIds),
            'product_types' => ProductType::query()->count(),
        ];
    }
}
