<?php

namespace App\Lunar\ActivityLog;

use Lunar\Admin\Support\ActivityLog\AbstractRender;
use Spatie\Activitylog\Models\Activity;

class ProductFiltersUpdate extends AbstractRender
{
    public function getEvent(): string
    {
        return 'shopdock-filters-update';
    }

    public function render(Activity $log)
    {
        return view('shopdock.activity-log.product-filters-update', [
            'added' => $log->getExtraProperty('added') ?? [],
            'removed' => $log->getExtraProperty('removed') ?? [],
        ]);
    }
}
