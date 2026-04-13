<?php

namespace App\Console\Commands;

use App\Support\ShopDock\SyncBadgeDefaults;
use Illuminate\Console\Command;

class SyncBadgeDefaultsCommand extends Command
{
    protected $signature = 'shopdock:sync-badge-defaults';

    protected $description = 'Synchronize ShopDock badge defaults.';

    public function handle(SyncBadgeDefaults $syncBadgeDefaults): int
    {
        $summary = $syncBadgeDefaults->handle();

        $this->components->info('ShopDock badge defaults synchronized.');
        $this->line("Badges: {$summary['badges_count']}");

        return self::SUCCESS;
    }
}
