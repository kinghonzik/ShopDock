<?php

namespace App\Console\Commands;

use App\Support\Legacy\LkkosmetikaStager;
use Illuminate\Console\Command;

class StageLegacyLkkosmetikaCommand extends Command
{
    protected $signature = 'legacy:stage-lkkosmetika
        {--source=legacy_mysql : Source database connection}';

    protected $description = 'Stage legacy LKKosmetika data into normalized legacy_* tables.';

    public function handle(LkkosmetikaStager $stager): int
    {
        $sourceConnection = (string) $this->option('source');

        $this->components->info(sprintf(
            'Staging legacy LKKosmetika data from connection "%s".',
            $sourceConnection,
        ));

        try {
            $stats = $stager->stage(
                sourceConnection: $sourceConnection,
            );
        } catch (\Throwable $e) {
            $this->components->error($e->getMessage());

            report($e);

            return self::FAILURE;
        }

        $this->newLine();
        $this->table(
            ['Metric', 'Value'],
            [
                ['Brands', $stats['brands']],
                ['Categories', $stats['categories']],
                ['Usages', $stats['usages']],
                ['Documents', $stats['documents']],
                ['Settings', $stats['settings']],
                ['Shipping options', $stats['shipping_options']],
                ['Payment options', $stats['payment_options']],
                ['Source product rows', $stats['source_product_rows']],
                ['Unique products staged', $stats['products']],
                ['Duplicate source rows skipped', $stats['duplicate_product_rows']],
                ['Variants', $stats['variants']],
                ['Media items', $stats['media']],
                ['Specifications', $stats['specifications']],
            ],
        );

        return self::SUCCESS;
    }
}
