<?php

namespace App\Lunar\Filament\Widgets\Dashboard\Orders;

use App\Lunar\Filament\Widgets\Dashboard\Orders\Concerns\FormatsLocalizedMonthLabels;
use Carbon\CarbonPeriod;
use Lunar\Admin\Filament\Widgets\Dashboard\Orders\AverageOrderValueChart;
use Lunar\Models\Currency;
use Lunar\Models\CustomerGroup;

class LocalizedAverageOrderValueChart extends AverageOrderValueChart
{
    use FormatsLocalizedMonthLabels;

    protected function getOptions(): array
    {
        $customerGroups = CustomerGroup::get();

        $date = now()->settings([
            'monthOverflow' => false,
        ]);

        $from = $date->clone()->subYear();
        $periodDates = collect(CarbonPeriod::create($from, '1 month', $date))
            ->map(fn ($periodDate) => $periodDate->copy())
            ->values();

        $series = $customerGroups->mapWithKeys(function ($group) use ($date, $from, $periodDates) {
            $query = $this->getOrderQuery($from, $date);
            $guestOrders = collect();

            if ($group->default) {
                $guestOrders = $query->clone()->with(['currency'])->whereNull('user_id')->whereNull('customer_id')
                    ->selectRaw('MAX(currency_code) as currency_code')
                    ->selectRaw('ROUND(AVG(total), 0) as total')
                    ->selectRaw('ROUND(AVG(shipping_total), 0) as shipping_total')
                    ->selectRaw('ROUND(AVG(discount_total), 0) as discount_total')
                    ->selectRaw('ROUND(AVG(sub_total), 0) as sub_total')
                    ->selectRaw('ROUND(AVG(tax_total), 0) as tax_total')
                    ->selectRaw(db_date('placed_at', '%Y-%m', 'date'))
                    ->groupByRaw('date')
                    ->orderByRaw('date desc')
                    ->get();
            }

            $result = $query->whereHas(
                'customer',
                fn ($relation) => $relation->whereHas(
                    'customerGroups',
                    fn ($subRelation) => $subRelation->where("{$group->getTable()}.id", '=', $group->id)
                )
            )->selectRaw('MAX(currency_code) as currency_code')
                ->selectRaw('ROUND(AVG(total), 0) as total')
                ->selectRaw('ROUND(AVG(shipping_total), 0) as shipping_total')
                ->selectRaw('ROUND(AVG(discount_total), 0) as discount_total')
                ->selectRaw('ROUND(AVG(sub_total), 0) as sub_total')
                ->selectRaw('ROUND(AVG(tax_total), 0) as tax_total')
                ->selectRaw(db_date('placed_at', '%Y-%m', 'date'))
                ->groupByRaw('date')
                ->orderByRaw('date desc')
                ->get();

            $merged = collect([
                ...$result,
                ...$guestOrders,
            ]);

            $data = $periodDates->map(function ($periodDate) use ($merged) {
                $result = $merged->first(function ($month) use ($periodDate) {
                    return $month->date == $periodDate->format('Y-m');
                });

                return $result?->sub_total->decimal ?: 0;
            });

            return [
                $group->handle => [
                    'name' => $group->name,
                    'data' => $data,
                ],
            ];
        });

        $labels = $periodDates
            ->map(fn ($periodDate) => $this->localizedMonthLabel($periodDate, true))
            ->all();

        $currency = Currency::getDefault();

        return [
            'chart' => [
                'type' => 'area',
                'toolbar' => [
                    'show' => false,
                ],
            ],
            'dataLabels' => [
                'enabled' => false,
            ],
            'series' => $series->values()->toArray(),
            'xaxis' => [
                'categories' => $labels,
            ],
            'yaxis' => [
                'title' => [
                    'text' => __('lunarpanel::widgets.dashboard.orders.order_totals_chart.yaxis.label', [
                        'currency' => $currency->code,
                    ]),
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
