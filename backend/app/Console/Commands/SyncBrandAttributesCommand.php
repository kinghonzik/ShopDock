<?php

namespace App\Console\Commands;

use App\Support\ShopDock\SyncBrandAttributes;
use Illuminate\Console\Command;

class SyncBrandAttributesCommand extends Command
{
    protected $signature = 'shopdock:sync-brand-attributes';

    protected $description = 'Synchronize ShopDock brand attributes for brand content editing.';

    public function handle(SyncBrandAttributes $syncBrandAttributes): int
    {
        $summary = $syncBrandAttributes->handle();

        $this->components->info('ShopDock brand attributes synchronized.');
        $this->line("Attributes: {$summary['attributes']}");

        return self::SUCCESS;
    }
}
