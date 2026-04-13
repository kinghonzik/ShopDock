<?php

namespace App\Lunar\Extensions;

use App\Lunar\Filament\Widgets\Dashboard\Orders\LocalizedAverageOrderValueChart;
use App\Lunar\Filament\Widgets\Dashboard\Orders\LocalizedNewVsReturningCustomersChart;
use App\Lunar\Filament\Widgets\Dashboard\Orders\LocalizedOrdersSalesChart;
use App\Lunar\Filament\Widgets\Dashboard\Orders\LocalizedOrderTotalsChart;
use Lunar\Admin\Filament\Widgets\Dashboard\Orders\AverageOrderValueChart;
use Lunar\Admin\Filament\Widgets\Dashboard\Orders\NewVsReturningCustomersChart;
use Lunar\Admin\Filament\Widgets\Dashboard\Orders\OrdersSalesChart;
use Lunar\Admin\Filament\Widgets\Dashboard\Orders\OrderTotalsChart;
use Lunar\Admin\Support\Extending\BaseExtension;

class DashboardExtension extends BaseExtension
{
    public function getChartWidgets(array $widgets): array
    {
        return array_map(
            fn (string $widget): string => match ($widget) {
                OrderTotalsChart::class => LocalizedOrderTotalsChart::class,
                OrdersSalesChart::class => LocalizedOrdersSalesChart::class,
                AverageOrderValueChart::class => LocalizedAverageOrderValueChart::class,
                NewVsReturningCustomersChart::class => LocalizedNewVsReturningCustomersChart::class,
                default => $widget,
            },
            $widgets
        );
    }
}
