<?php

namespace App\Console\Commands;

use App\Support\ShopDock\SyncCheckoutDefaults;
use Illuminate\Console\Command;

class SyncCheckoutDefaultsCommand extends Command
{
    protected $signature = 'shopdock:sync-checkout-defaults';

    protected $description = 'Synchronize ShopDock shipping and payment method defaults.';

    public function handle(SyncCheckoutDefaults $syncCheckoutDefaults): int
    {
        $summary = $syncCheckoutDefaults->handle();

        $this->components->info('ShopDock checkout defaults synchronized.');
        $this->line("Shipping methods: {$summary['shipping_methods_count']}");
        $this->line("Payment methods: {$summary['payment_methods_count']}");
        $this->line("Allowed combinations: {$summary['combinations_count']}");

        return self::SUCCESS;
    }
}
