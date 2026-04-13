<?php

namespace App\Lunar\Filament\Widgets\Dashboard\Orders;

use App\Lunar\Filament\Widgets\Dashboard\Orders\Concerns\FormatsLocalizedMonthLabels;
use Carbon\CarbonPeriod;
use Lunar\Admin\Filament\Widgets\Dashboard\Orders\OrdersSalesChart;
use Lunar\Facades\DB;
use Lunar\Models\Currency;

class LocalizedOrdersSalesChart extends OrdersSalesChart
{
    use FormatsLocalizedMonthLabels;

    protected function getOptions(): array
    {
        $currency = Currency::getDefault();
        $date = now()->settings([
            'monthOverflow' => false,
        ]);

        $from = $date->clone()->subYear();
        $periodDates = collect(CarbonPeriod::create($from, '1 month', $date))
            ->map(fn ($periodDate) => $periodDate->copy())
            ->values();

        $orders = $this->getOrderQuery($from, $date)
            ->select(
                DB::RAW('MAX(currency_code) as currency_code'),
                DB::RAW('SUM(total) as total'),
                DB::RAW('COUNT(*) as count'),
                DB::RAW('SUM(shipping_total) as shipping_total'),
                DB::RAW('SUM(discount_total) as discount_total'),
                DB::RAW('SUM(sub_total) as sub_total'),
                DB::RAW('SUM(tax_total) as tax_total'),
                DB::RAW(db_date('placed_at', '%Y%m', 'monthstamp'))
            )->groupBy(
                DB::RAW('monthstamp'),
                DB::RAW(db_date('placed_at', '%Y-%m'))
            )->orderBy(DB::RAW(db_date('placed_at', '%Y-%m')), 'asc')->get();

        $labels = [];
        $ordersData = [];
        $salesData = [];

        foreach ($periodDates as $periodDate) {
            $labels[] = $this->localizedMonthLabel($periodDate, true);

            $report = $orders->first(function ($record) use ($periodDate) {
                return $record->monthstamp == $periodDate->format('Ym');
            });

            $ordersData[] = (int) ($report?->count ?: 0);
            $salesData[] = $report?->sub_total->decimal ?: 0;
        }

        return [
            'chart' => [
                'type' => 'area',
                'stacked' => false,
                'toolbar' => [
                    'show' => false,
                ],
            ],
            'dataLabels' => [
                'enabled' => false,
            ],
            'series' => [
                [
                    'name' => __('lunarpanel::widgets.dashboard.orders.order_sales_chart.series_one.label'),
                    'data' => $ordersData,
                ],
                [
                    'name' => __('lunarpanel::widgets.dashboard.orders.order_sales_chart.series_two.label'),
                    'data' => $salesData,
                ],
            ],
            'xaxis' => [
                'categories' => $labels,
            ],
            'yaxis' => [
                [
                    'seriesName' => 'OrderCount',
                    'min' => 0,
                    'decimalsInFloat' => 0,
                    'title' => [
                        'text' => __('lunarpanel::widgets.dashboard.orders.order_sales_chart.yaxis.series_one.label'),
                    ],
                ],
                [
                    'seriesName' => 'SalesRevenue',
                    'opposite' => true,
                    'title' => [
                        'text' => __('lunarpanel::widgets.dashboard.orders.order_sales_chart.yaxis.series_two.label', [
                            'currency' => $currency->code,
                        ]),
                    ],
                ],
            ],
        ];
    }
}
