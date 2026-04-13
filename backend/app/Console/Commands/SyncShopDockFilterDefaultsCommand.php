<?php

namespace App\Console\Commands;

use App\Support\ShopDock\SyncFilterDefaults;
use Illuminate\Console\Command;

class SyncShopDockFilterDefaultsCommand extends Command
{
    protected $signature = 'shopdock:sync-filter-defaults';

    protected $description = 'Synchronize default ShopDock storefront filter groups and values.';

    public function handle(SyncFilterDefaults $syncFilterDefaults): int
    {
        $summary = $syncFilterDefaults->handle();

        $this->components->info('ShopDock filter defaults synchronized.');
        $this->line("Filter groups: {$summary['groups_count']}");
        $this->line("Filter values: {$summary['values_count']}");

        return self::SUCCESS;
    }
}
