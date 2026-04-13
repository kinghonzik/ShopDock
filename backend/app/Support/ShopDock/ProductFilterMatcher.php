<?php

namespace App\Support\ShopDock;

use App\Models\FilterGroup;
use App\Models\FilterValue;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Lunar\Models\Product;

class ProductFilterMatcher
{
    /**
     * @return array{
     *   processed_products:int,
     *   matched_products:int,
     *   new_assignments:int,
     *   groups:array<string,int>,
     *   samples:array<int,array{name:string,slug:string,matches:array<string,array<int,string>>}>
     * }
     */
    public function handle(bool $dryRun = true): array
    {
        $valueMap = FilterGroup::query()
            ->with('values')
            ->whereIn('handle', ['typ-produktu', 'oblast-pouziti', 'ucinek', 'typ-pleti'])
            ->get()
            ->mapWithKeys(fn (FilterGroup $group) => [
                $group->handle => $group->values->keyBy('handle'),
            ]);

        $summary = [
            'processed_products' => 0,
            'matched_products' => 0,
            'new_assignments' => 0,
            'groups' => [
                'typ-produktu' => 0,
                'oblast-pouziti' => 0,
                'ucinek' => 0,
                'typ-pleti' => 0,
            ],
            'samples' => [],
        ];

        Product::query()
            ->with(['defaultUrl', 'shopdockFilterValues.filterGroup'])
            ->orderBy('id')
            ->get()
            ->each(function (Product $product) use (&$summary, $valueMap, $dryRun): void {
                $summary['processed_products']++;

                $matches = $this->suggestForProduct($product);

                if ($matches === []) {
                    return;
                }

                $currentIds = $product->shopdockFilterValues
                    ->whereIn('filterGroup.handle', array_keys($matches))
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $newIds = collect($matches)
                    ->flatMap(function (array $handles, string $groupHandle) use ($valueMap) {
                        $values = $valueMap[$groupHandle] ?? collect();

                        return collect($handles)
                            ->map(fn (string $handle) => $values->get($handle)?->id)
                            ->filter()
                            ->map(fn ($id) => (int) $id);
                    })
                    ->unique()
                    ->values()
                    ->all();

                $attachIds = array_values(array_diff($newIds, $currentIds));

                if ($attachIds === []) {
                    return;
                }

                if (! $dryRun) {
                    $product->shopdockFilterValues()->syncWithoutDetaching($attachIds);
                }

                $summary['matched_products']++;
                $summary['new_assignments'] += count($attachIds);

                foreach ($matches as $groupHandle => $handles) {
                    $summary['groups'][$groupHandle] += count($handles);
                }

                if (count($summary['samples']) < 15) {
                    $summary['samples'][] = [
                        'name' => (string) $product->translateAttribute('name'),
                        'slug' => (string) $product->defaultUrl?->slug,
                        'matches' => $matches,
                    ];
                }
            });

        return $summary;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function suggestForProduct(Product $product): array
    {
        $name = (string) $product->translateAttribute('name');
        $shortDescription = (string) $product->translateAttribute('short_description');
        $description = (string) $product->translateAttribute('description');
        $specifications = (string) $product->translateAttribute('specifications');

        $surfaceText = $this->normalizeText(implode(' ', [$name, $shortDescription]));
        $fullText = $this->normalizeText(implode(' ', [
            $name,
            $shortDescription,
            $description,
            $specifications,
        ]));

        $matches = [
            'typ-produktu' => $this->matchProductTypes($surfaceText),
            'oblast-pouziti' => $this->matchUsageAreas($surfaceText, $fullText),
            'ucinek' => $this->matchEffects($surfaceText, $fullText),
            'typ-pleti' => $this->matchSkinTypes($surfaceText),
        ];

        return collect($matches)
            ->map(fn (array $handles) => array_values(array_unique($handles)))
            ->filter(fn (array $handles) => $handles !== [])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function matchProductTypes(string $surfaceText): array
    {
        $rules = [
            'serum' => ['\bserum\b'],
            'krem' => ['\bkrem\b', '\bcreme\b'],
            'maska' => ['\bmaska\b', '\bmask\b'],
            'peeling' => ['\bpeeling\b'],
            'gel' => ['\bgel\b'],
            'tonikum' => ['\btonikum\b', '\btonic\b', '\bmlha\b'],
            'olej' => ['\bolej\b', '\boil\b'],
            'mleko' => ['\bmleko\b', '\bmilk\b'],
            'pena' => ['\bpena\b', '\bfoam\b'],
            'barva' => ['\bbarva\b', '\bbarvu\b', '\btint\b'],
            'pigment' => ['\bpigment\b'],
            'doplnky' => ['\bstetecek\b', '\bkalisek\b', '\bsablon', '\bsada\b', '\baktivator\b', '\brozjasnovac\b'],
        ];

        $matched = [];

        foreach ($rules as $handle => $patterns) {
            if ($this->matchesAny($surfaceText, $patterns)) {
                $matched[] = $handle;
            }
        }

        return $matched;
    }

    /**
     * @return array<int, string>
     */
    protected function matchUsageAreas(string $surfaceText, string $fullText): array
    {
        $surfaceRules = [
            'oblicej' => ['\boblicej\b', '\bplet', '\bkrk\b', '\bdekolt\b', '\boci\b'],
            'ruce' => ['\bruce\b'],
            'oboci' => ['\boboci\b', '\bbrow'],
            'rasy' => ['\brasy\b', '\blash'],
            'vlasy' => ['\bvlasy\b', '\bhair\b'],
            'telo' => ['\btelo\b', '\bbody\b', '\bmasazn'],
        ];

        $contextRules = [
            'oblicej' => ['\bna oblicej\b', '\bpletov', '\bkontury oci\b'],
            'ruce' => ['\bna ruce\b'],
            'oboci' => ['\bna oboci\b'],
            'rasy' => ['\bna rasy\b'],
            'vlasy' => ['\bna vlasy\b'],
            'telo' => ['\bna telo\b'],
        ];

        $matched = [];

        foreach ($surfaceRules as $handle => $patterns) {
            if ($this->matchesAny($surfaceText, $patterns) || $this->matchesAny($fullText, $contextRules[$handle] ?? [])) {
                $matched[] = $handle;
            }
        }

        return $matched;
    }

    /**
     * @return array<int, string>
     */
    protected function matchEffects(string $surfaceText, string $fullText): array
    {
        $rules = [
            'hydratace' => ['\bhydrat', '\bhyaluron', '\bvlhk'],
            'cisteni' => ['\bcistic', '\bcleans', '\bodlic', '\bdetox'],
            'regenerace' => ['\bregener', '\bobnov', '\brepair'],
            'anti-age' => ['\banti age\b', '\banti-age\b', '\bstarn', '\bomlaz'],
            'zklidneni' => ['\bzklid', '\bpanthenol', '\bbezalkohol', '\blevandul', '\bsoothing'],
            'rozjasneni' => ['\brozjasn', '\bbright'],
            'lifting' => ['\blifting\b', '\bvypin'],
            'vyziva' => ['\bvyziv', '\bnourish', '\bargan', '\bbambuck'],
        ];

        $matched = [];

        foreach ($rules as $handle => $patterns) {
            if ($this->matchesAny($surfaceText, $patterns) || $this->matchesAny($fullText, $patterns)) {
                $matched[] = $handle;
            }
        }

        return $matched;
    }

    /**
     * @return array<int, string>
     */
    protected function matchSkinTypes(string $surfaceText): array
    {
        $isFaceRelated = $this->matchesAny($surfaceText, ['\boblicej\b', '\bplet', '\bkrk\b', '\bdekolt\b', '\boci\b']);

        if (! $isFaceRelated) {
            return [];
        }

        $rules = [
            'sucha' => ['\bsucha\b'],
            'citliva' => ['\bcitliv'],
            'mastna' => ['\bmastna\b'],
            'smisena' => ['\bsmisena\b'],
            'zrala' => ['\bzrala\b'],
            'normalni' => ['\bnormalni\b'],
            'problematicka' => ['\bproblemat', '\bakne\b', '\bnedokonal'],
        ];

        $matched = [];

        foreach ($rules as $handle => $patterns) {
            if ($this->matchesAny($surfaceText, $patterns)) {
                $matched[] = $handle;
            }
        }

        return $matched;
    }

    protected function normalizeText(string $value): string
    {
        $plain = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = Str::ascii(mb_strtolower($plain));
        $plain = preg_replace('/[^a-z0-9]+/u', ' ', $plain) ?? '';

        return trim($plain);
    }

    /**
     * @param  array<int, string>  $patterns
     */
    protected function matchesAny(string $text, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (preg_match('/'.$pattern.'/u', $text) === 1) {
                return true;
            }
        }

        return false;
    }
}
