<?php

namespace App\Console\Commands;

use App\Support\Legacy\LkkosmetikaCatalogImporter;
use Illuminate\Console\Command;

class ImportLegacyLkkosmetikaToLunarCommand extends Command
{
    protected $signature = 'legacy:import-lunar {--fresh : Clear current catalog data before importing}';

    protected $description = 'Import normalized legacy LKKosmetika catalog data into Lunar.';

    public function handle(LkkosmetikaCatalogImporter $importer): int
    {
        $summary = $importer->import(
            fresh: (bool) $this->option('fresh'),
        );

        $this->components->info('Legacy catalog import completed.');
        $this->line("Brands: {$summary['brands']}");
        $this->line("Collections: {$summary['collections']}");
        $this->line("Products: {$summary['products']}");
        $this->line("Variants: {$summary['variants']}");
        $this->line("Tagged products: {$summary['tagged_products']}");
        $this->line("Filter groups: {$summary['filter_groups']}");
        $this->line("Filter values: {$summary['filter_values']}");
        $this->line("Media imported: {$summary['media']}");
        $this->line("Media missing: {$summary['missing_media']}");
        $this->line("Fresh import: ".($summary['fresh'] ? 'yes' : 'no'));

        return self::SUCCESS;
    }
}
