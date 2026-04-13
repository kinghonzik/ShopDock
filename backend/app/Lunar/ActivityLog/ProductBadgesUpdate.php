<?php

namespace App\Lunar\ActivityLog;

use Lunar\Admin\Support\ActivityLog\AbstractRender;
use Spatie\Activitylog\Models\Activity;

class ProductBadgesUpdate extends AbstractRender
{
    public function getEvent(): string
    {
        return 'shopdock-badges-update';
    }

    public function render(Activity $log)
    {
        return view('shopdock.activity-log.product-badges-update', [
            'added' => $log->getExtraProperty('added') ?? [],
            'removed' => $log->getExtraProperty('removed') ?? [],
        ]);
    }
}
