<?php

namespace App\Console\Commands;

use App\Support\ShopDock\SyncMailTemplates;
use Illuminate\Console\Command;

class SyncMailTemplatesCommand extends Command
{
    protected $signature = 'shopdock:sync-mail-templates';

    protected $description = 'Synchronize ShopDock mail templates.';

    public function handle(SyncMailTemplates $syncMailTemplates): int
    {
        $summary = $syncMailTemplates->handle();

        $this->components->info('ShopDock mail templates synchronized.');
        $this->line("Templates: {$summary['templates_count']}");

        return self::SUCCESS;
    }
}
