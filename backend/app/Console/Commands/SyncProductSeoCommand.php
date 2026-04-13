<?php

namespace App\Console\Commands;

use App\Support\ShopDock\SyncCatalogAttributes;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Lunar\FieldTypes\Text;
use Lunar\FieldTypes\TranslatedText;
use Lunar\Models\Language;
use Lunar\Models\Product;

class SyncProductSeoCommand extends Command
{
    protected $signature = 'shopdock:sync-product-seo';

    protected $description = 'Ensure SEO product attributes exist and backfill missing meta title/description values.';

    public function handle(SyncCatalogAttributes $catalogAttributes): int
    {
        $catalogAttributes->handle();

        $language = Language::getDefault();

        if (! $language) {
            $this->error('No default language found.');

            return self::FAILURE;
        }

        $productsUpdated = 0;
        $metaTitlesFilled = 0;
        $metaDescriptionsFilled = 0;

        Product::query()->chunkById(50, function ($products) use ($language, &$productsUpdated, &$metaTitlesFilled, &$metaDescriptionsFilled): void {
            foreach ($products as $product) {
                $attributeData = collect($product->attribute_data ?? []);
                $changed = false;

                $metaTitle = trim((string) $product->translateAttribute('meta_title'));
                if ($metaTitle === '') {
                    $fallbackTitle = trim((string) $product->translateAttribute('name'));

                    if ($fallbackTitle !== '') {
                        $attributeData->put('meta_title', $this->translatedText($fallbackTitle, $language->code));
                        $metaTitlesFilled++;
                        $changed = true;
                    }
                }

                $metaDescription = trim((string) $product->translateAttribute('meta_description'));
                if ($metaDescription === '') {
                    $fallbackDescription = $this->buildMetaDescription(
                        (string) $product->translateAttribute('short_description'),
                        (string) $product->translateAttribute('description'),
                    );

                    if ($fallbackDescription !== '') {
                        $attributeData->put('meta_description', $this->translatedText($fallbackDescription, $language->code));
                        $metaDescriptionsFilled++;
                        $changed = true;
                    }
                }

                if (! $changed) {
                    continue;
                }

                $product->attribute_data = $attributeData;
                $product->save();
                $productsUpdated++;
            }
        });

        $this->table(
            ['Metric', 'Value'],
            [
                ['Products updated', $productsUpdated],
                ['Meta titles filled', $metaTitlesFilled],
                ['Meta descriptions filled', $metaDescriptionsFilled],
            ]
        );

        return self::SUCCESS;
    }

    protected function buildMetaDescription(string $shortDescription, string $description): string
    {
        $source = $shortDescription !== '' ? $shortDescription : $description;
        $plain = trim(html_entity_decode(strip_tags($source), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($plain === '') {
            return '';
        }

        return Str::limit(preg_replace('/\s+/u', ' ', $plain) ?? $plain, 160, '...');
    }

    protected function translatedText(string $value, string $locale): TranslatedText
    {
        return new TranslatedText([
            $locale => new Text($value),
        ]);
    }
}
