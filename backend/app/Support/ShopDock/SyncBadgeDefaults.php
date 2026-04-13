<?php

namespace App\Support\ShopDock;

use App\Models\Badge;
use Illuminate\Support\Facades\DB;

class SyncBadgeDefaults
{
    /**
     * @return array{badges_count:int}
     */
    public function handle(): array
    {
        return DB::transaction(function (): array {
            $count = 0;

            foreach (DefaultBadgeCatalog::badges() as $badge) {
                Badge::query()->updateOrCreate(
                    ['handle' => $badge['handle']],
                    [
                        'name' => $badge['name'],
                        'position' => $badge['position'],
                        'is_public' => true,
                    ]
                );

                $count++;
            }

            return [
                'badges_count' => $count,
            ];
        });
    }
}
