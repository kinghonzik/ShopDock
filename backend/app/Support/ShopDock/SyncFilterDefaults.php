<?php

namespace App\Support\ShopDock;

use App\Models\FilterGroup;
use App\Models\FilterValue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SyncFilterDefaults
{
    /**
     * @return array{groups_count:int,values_count:int,groups:array<string, FilterGroup>,values:array<string, array<string, FilterValue>>}
     */
    public function handle(): array
    {
        return DB::transaction(function (): array {
            FilterGroup::query()->where('handle', 'pouziti')->delete();

            $groupMap = [];
            $valueMap = [];
            $valuesCount = 0;

            foreach (DefaultFilterCatalog::groups() as $groupIndex => $definition) {
                $group = FilterGroup::query()->updateOrCreate(
                    ['handle' => $definition['handle']],
                    [
                        'name' => $definition['name'],
                        'selection_mode' => $definition['selection_mode'],
                        'is_public' => true,
                        'position' => $definition['position'] ?? (($groupIndex + 1) * 10),
                    ]
                );

                $groupMap[$group->handle] = $group;
                $valueHandles = [];

                foreach ($definition['values'] as $valueIndex => $valueDefinition) {
                    $value = FilterValue::query()->updateOrCreate(
                        [
                            'filter_group_id' => $group->id,
                            'handle' => $valueDefinition['handle'],
                        ],
                        [
                            'name' => $valueDefinition['name'],
                            'is_public' => true,
                            'position' => $valueDefinition['position'] ?? (($valueIndex + 1) * 10),
                        ]
                    );

                    $valueHandles[] = $value->handle;
                    $valueMap[$group->handle][$value->handle] = $value;
                    $valuesCount++;
                }

                FilterValue::query()
                    ->where('filter_group_id', $group->id)
                    ->whereNotIn('handle', $valueHandles)
                    ->update(['is_public' => false]);
            }

            return [
                'groups_count' => count($groupMap),
                'values_count' => $valuesCount,
                'groups' => $groupMap,
                'values' => $valueMap,
            ];
        });
    }
}
