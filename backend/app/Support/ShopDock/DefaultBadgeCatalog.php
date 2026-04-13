<?php

namespace App\Support\ShopDock;

class DefaultBadgeCatalog
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function badges(): array
    {
        return [
            [
                'handle' => 'novinka',
                'name' => ['cs' => 'Novinka', 'en' => 'New'],
                'position' => 10,
            ],
            [
                'handle' => 'doporucujeme',
                'name' => ['cs' => 'Doporucujeme', 'en' => 'Recommended'],
                'position' => 20,
            ],
            [
                'handle' => 'bestseller',
                'name' => ['cs' => 'Bestseller', 'en' => 'Bestseller'],
                'position' => 30,
            ],
            [
                'handle' => 'akce',
                'name' => ['cs' => 'Akce', 'en' => 'Sale'],
                'position' => 40,
            ],
            [
                'handle' => 'vyprodava-se',
                'name' => ['cs' => 'Vyprodava se', 'en' => 'Almost gone'],
                'position' => 50,
            ],
            [
                'handle' => 'jen-online',
                'name' => ['cs' => 'Jen online', 'en' => 'Online only'],
                'position' => 60,
            ],
            [
                'handle' => 'darkovy-tip',
                'name' => ['cs' => 'Darkovy tip', 'en' => 'Gift tip'],
                'position' => 70,
            ],
        ];
    }
}
