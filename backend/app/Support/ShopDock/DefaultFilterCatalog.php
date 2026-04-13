<?php

namespace App\Support\ShopDock;

class DefaultFilterCatalog
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function groups(): array
    {
        return [
            [
                'handle' => 'typ-produktu',
                'name' => [
                    'cs' => 'Typ produktu',
                    'en' => 'Product type',
                ],
                'selection_mode' => 'multiple',
                'position' => 10,
                'values' => [
                    ['handle' => 'serum', 'name' => ['cs' => 'Serum', 'en' => 'Serum']],
                    ['handle' => 'krem', 'name' => ['cs' => 'Krem', 'en' => 'Cream']],
                    ['handle' => 'maska', 'name' => ['cs' => 'Maska', 'en' => 'Mask']],
                    ['handle' => 'peeling', 'name' => ['cs' => 'Peeling', 'en' => 'Peeling']],
                    ['handle' => 'gel', 'name' => ['cs' => 'Gel', 'en' => 'Gel']],
                    ['handle' => 'tonikum', 'name' => ['cs' => 'Tonikum', 'en' => 'Toner']],
                    ['handle' => 'olej', 'name' => ['cs' => 'Olej', 'en' => 'Oil']],
                    ['handle' => 'mleko', 'name' => ['cs' => 'Mleko', 'en' => 'Milk']],
                    ['handle' => 'pena', 'name' => ['cs' => 'Pena', 'en' => 'Foam']],
                    ['handle' => 'barva', 'name' => ['cs' => 'Barva', 'en' => 'Tint']],
                    ['handle' => 'pigment', 'name' => ['cs' => 'Pigment', 'en' => 'Pigment']],
                    ['handle' => 'doplnky', 'name' => ['cs' => 'Doplnky', 'en' => 'Accessories']],
                ],
            ],
            [
                'handle' => 'oblast-pouziti',
                'name' => [
                    'cs' => 'Oblast pouziti',
                    'en' => 'Usage area',
                ],
                'selection_mode' => 'multiple',
                'position' => 20,
                'values' => [
                    ['handle' => 'oblicej', 'name' => ['cs' => 'Oblicej', 'en' => 'Face']],
                    ['handle' => 'ruce', 'name' => ['cs' => 'Ruce', 'en' => 'Hands']],
                    ['handle' => 'oboci', 'name' => ['cs' => 'Oboci', 'en' => 'Brows']],
                    ['handle' => 'rasy', 'name' => ['cs' => 'Rasy', 'en' => 'Lashes']],
                    ['handle' => 'vlasy', 'name' => ['cs' => 'Vlasy', 'en' => 'Hair']],
                    ['handle' => 'telo', 'name' => ['cs' => 'Telo', 'en' => 'Body']],
                ],
            ],
            [
                'handle' => 'ucinek',
                'name' => [
                    'cs' => 'Ucinek',
                    'en' => 'Effect',
                ],
                'selection_mode' => 'multiple',
                'position' => 30,
                'values' => [
                    ['handle' => 'hydratace', 'name' => ['cs' => 'Hydratace', 'en' => 'Hydration']],
                    ['handle' => 'cisteni', 'name' => ['cs' => 'Cisteni', 'en' => 'Cleansing']],
                    ['handle' => 'regenerace', 'name' => ['cs' => 'Regenerace', 'en' => 'Regeneration']],
                    ['handle' => 'anti-age', 'name' => ['cs' => 'Anti-age', 'en' => 'Anti-age']],
                    ['handle' => 'zklidneni', 'name' => ['cs' => 'Zklidneni', 'en' => 'Soothing']],
                    ['handle' => 'rozjasneni', 'name' => ['cs' => 'Rozjasneni', 'en' => 'Brightening']],
                    ['handle' => 'lifting', 'name' => ['cs' => 'Lifting', 'en' => 'Lifting']],
                    ['handle' => 'vyziva', 'name' => ['cs' => 'Vyziva', 'en' => 'Nourishment']],
                ],
            ],
            [
                'handle' => 'typ-pleti',
                'name' => [
                    'cs' => 'Typ pleti',
                    'en' => 'Skin type',
                ],
                'selection_mode' => 'multiple',
                'position' => 40,
                'values' => [
                    ['handle' => 'sucha', 'name' => ['cs' => 'Sucha', 'en' => 'Dry']],
                    ['handle' => 'citliva', 'name' => ['cs' => 'Citliva', 'en' => 'Sensitive']],
                    ['handle' => 'mastna', 'name' => ['cs' => 'Mastna', 'en' => 'Oily']],
                    ['handle' => 'smisena', 'name' => ['cs' => 'Smisena', 'en' => 'Combination']],
                    ['handle' => 'zrala', 'name' => ['cs' => 'Zrala', 'en' => 'Mature']],
                    ['handle' => 'normalni', 'name' => ['cs' => 'Normalni', 'en' => 'Normal']],
                    ['handle' => 'problematicka', 'name' => ['cs' => 'Problematicka', 'en' => 'Problematic']],
                ],
            ],
        ];
    }
}
