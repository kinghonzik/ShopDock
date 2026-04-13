<?php

namespace App\Support\ShopDock;

use Illuminate\Support\Facades\DB;
use Lunar\Models\CustomerGroup;

class SyncCustomerGroups
{
    /**
     * @return array{default_group:string,registered_group:string}
     */
    public function handle(): array
    {
        return DB::transaction(function (): array {
            $defaultGroup = CustomerGroup::query()->firstWhere('default', true)
                ?? CustomerGroup::query()->firstWhere('handle', 'retail')
                ?? CustomerGroup::query()->firstWhere('handle', 'guest')
                ?? CustomerGroup::query()->create([
                    'name' => 'Guest',
                    'handle' => 'guest',
                    'default' => true,
                ]);

            $defaultGroup->forceFill([
                'name' => 'Guest',
                'handle' => 'guest',
                'default' => true,
            ])->save();

            CustomerGroup::query()
                ->where('id', '!=', $defaultGroup->id)
                ->where('default', true)
                ->update(['default' => false]);

            $registeredGroup = CustomerGroup::query()->updateOrCreate(
                ['handle' => 'registered'],
                [
                    'name' => 'Registered',
                    'default' => false,
                ]
            );

            return [
                'default_group' => $defaultGroup->handle,
                'registered_group' => $registeredGroup->handle,
            ];
        });
    }
}
