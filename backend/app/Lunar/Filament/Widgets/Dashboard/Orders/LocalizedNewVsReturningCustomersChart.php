<?php

namespace App\Lunar\Filament\Widgets\Dashboard\Orders;

use App\Lunar\Filament\Widgets\Dashboard\Orders\Concerns\FormatsLocalizedMonthLabels;
use Carbon\CarbonPeriod;
use Lunar\Admin\Filament\Widgets\Dashboard\Orders\NewVsReturningCustomersChart;
use Lunar\Facades\DB;

class LocalizedNewVsReturningCustomersChart extends NewVsReturningCustomersChart
{
    use FormatsLocalizedMonthLabels;

    protected function getOptions(): array
    {
        $date = now()->settings([
            'monthOverflow' => false,
        ]);

        $from = $date->clone()->subYear();
        $periodDates = collect(CarbonPeriod::create($from, '1 month', $date))
            ->map(fn ($periodDate) => $periodDate->copy())
            ->values();

        $results = $this->getOrderQuery($from, $date)
            ->select(
                DB::RAW('SUM(
                    CASE
                        WHEN new_customer THEN 1
                        ELSE 0
                    END
                ) as new_customer_count'),
                DB::RAW('SUM(
                    CASE
                        WHEN NOT new_customer THEN 1
                        ELSE 0
                    END
                ) as returning_customer_count'),
                DB::RAW('COUNT(*) as total'),
                DB::RAW(db_date('placed_at', '%Y%m', 'monthstamp'))
            )->groupBy(
                DB::RAW('monthstamp'),
                DB::RAW(db_date('placed_at', '%Y-%m'))
            )->orderBy(DB::RAW(db_date('placed_at', '%Y-%m')), 'desc')->get();

        $labels = [];
        $newCustomers = [];
        $returningCustomers = [];

        foreach ($periodDates as $periodDate) {
            $labels[] = $this->localizedMonthLabel($periodDate, true);

            $report = $results->first(function ($month) use ($periodDate) {
                return $month->monthstamp == $periodDate->format('Ym');
            });

            $returningCustomers[] = (int) $report?->returning_customer_count ?: 0;
            $newCustomers[] = (int) $report?->new_customer_count ?: 0;
        }

        return [
            'chart' => [
                'type' => 'bar',
                'stacked' => true,
                'toolbar' => [
                    'show' => false,
                ],
            ],
            'dataLabels' => [
                'enabled' => false,
            ],
            'series' => [
                [
                    'name' => __('lunarpanel::widgets.dashboard.orders.new_returning_customers.series_one.label'),
                    'data' => $newCustomers,
                ],
                [
                    'name' => __('lunarpanel::widgets.dashboard.orders.new_returning_customers.series_two.label'),
                    'data' => $returningCustomers,
                ],
            ],
            'xaxis' => [
                'categories' => $labels,
            ],
            'yaxis' => [
                'title' => [
                    'text' => __('shopdock.admin.dashboard.customers_yaxis'),
                ],
            ],
            'tooltip' => [
                'x' => [
                    'format' => 'dd MMM yyyy',
                ],
            ],
        ];
    }
}
