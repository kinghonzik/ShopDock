<?php

namespace App\Console\Commands;

use App\Support\ShopDock\SyncCustomerGroups;
use Illuminate\Console\Command;

class SyncCustomerGroupsCommand extends Command
{
    protected $signature = 'shopdock:sync-customer-groups';

    protected $description = 'Synchronize ShopDock customer groups for guest and registered storefront users.';

    public function handle(SyncCustomerGroups $syncCustomerGroups): int
    {
        $summary = $syncCustomerGroups->handle();

        $this->components->info('ShopDock customer groups synchronized.');
        $this->line("Default group: {$summary['default_group']}");
        $this->line("Registered group: {$summary['registered_group']}");

        return self::SUCCESS;
    }
}
