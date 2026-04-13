<?php

namespace App\Console\Commands;

use App\Support\ShopDock\ProductFilterMatcher;
use Illuminate\Console\Command;

class MatchProductFiltersCommand extends Command
{
    protected $signature = 'shopdock:match-product-filters {--dry-run : Only preview suggested assignments}';

    protected $description = 'Suggest or apply default storefront filter values to products based on names and descriptions.';

    public function handle(ProductFilterMatcher $matcher): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $summary = $matcher->handle($dryRun);

        $this->components->info($dryRun
            ? 'Storefront filter matching preview completed.'
            : 'Storefront filter matching applied.'
        );

        $this->line("Processed products: {$summary['processed_products']}");
        $this->line("Matched products: {$summary['matched_products']}");
        $this->line("New assignments: {$summary['new_assignments']}");

        foreach ($summary['groups'] as $group => $count) {
            $this->line("{$group}: {$count}");
        }

        if ($summary['samples'] !== []) {
            $this->newLine();
            $this->table(
                ['Product', 'Slug', 'Matches'],
                collect($summary['samples'])->map(fn (array $sample) => [
                    $sample['name'],
                    $sample['slug'],
                    collect($sample['matches'])
                        ->map(fn (array $values, string $group) => $group.': '.implode(', ', $values))
                        ->implode(' | '),
                ])->all()
            );
        }

        return self::SUCCESS;
    }
}
