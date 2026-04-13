<?php

namespace App\Console\Commands;

use App\Support\ShopDock\SyncDefaults;
use Illuminate\Console\Command;

class SyncShopDockDefaultsCommand extends Command
{
    protected $signature = 'shopdock:sync-defaults';

    protected $description = 'Synchronize ShopDock defaults for branding-related locale and currency settings.';

    public function handle(SyncDefaults $syncDefaults): int
    {
        $summary = $syncDefaults->handle();

        $this->components->info('ShopDock defaults synchronized.');
        $this->line("Default language: {$summary['language']}");
        $this->line("Default currency: {$summary['currency']}");
        $this->line("Copied price rows to CZK: {$summary['copied_prices']}");
        $this->line("Channel URL: {$summary['channel_url']}");
        $this->line("Tax display: {$summary['tax_display']}");

        return self::SUCCESS;
    }
}
