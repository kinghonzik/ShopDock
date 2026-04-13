<?php

namespace App\Lunar\Filament\Widgets\Dashboard\Orders\Concerns;

use Carbon\CarbonInterface;

trait FormatsLocalizedMonthLabels
{
    protected function localizedMonthLabel(CarbonInterface $date, bool $withYear = false): string
    {
        $format = $withYear ? 'F Y' : 'F';

        return $date
            ->copy()
            ->locale(app()->getLocale())
            ->translatedFormat($format);
    }
}
