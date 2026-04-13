<?php

namespace App\Lunar\Extensions;

use App\Models\Badge;
use App\Models\FilterGroup;
use App\Models\FilterValue;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Lunar\Admin\Support\Extending\EditPageExtension;

class EditProductPageExtension extends EditPageExtension
{
    public function extendForm(Form $form): Form
    {
        $badges = Badge::query()
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $groups = FilterGroup::query()
            ->with(['values' => fn ($query) => $query->orderBy('position')->orderBy('id')])
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->filter(fn (FilterGroup $group) => $group->values->isNotEmpty())
            ->values();

        if ($groups->isEmpty()) {
            if ($badges->isEmpty()) {
                return $form;
            }

            return $form->schema([
                ...$form->getComponents(),
                Section::make(__('shopdock.admin.badges.product.section_title'))
                    ->description(__('shopdock.admin.badges.product.section_description'))
                    ->schema([
                        CheckboxList::make('shopdock_badges')
                            ->label(__('shopdock.admin.badges.product.field_label'))
                            ->options($badges->mapWithKeys(fn (Badge $badge) => [$badge->id => $badge->label()])->all())
                            ->columns(2),
                    ])
                    ->columns(1)
                    ->collapsible(),
            ]);
        }

        $fields = [];

        foreach ($groups as $group) {
            $options = $group->values
                ->mapWithKeys(fn (FilterValue $value) => [$value->id => $value->label()])
                ->all();

            $statePath = "shopdock_filters.{$group->id}";

            if ($group->selection_mode === FilterGroup::SELECTION_SINGLE) {
                $fields[] = Select::make($statePath)
                    ->label($group->label())
                    ->options($options)
                    ->native(false)
                    ->searchable()
                    ->preload();

                continue;
            }

            $fields[] = CheckboxList::make($statePath)
                ->label($group->label())
                ->options($options)
                ->columns(2);
        }

        return $form->schema([
            ...$form->getComponents(),
            Section::make(__('shopdock.admin.badges.product.section_title'))
                ->description(__('shopdock.admin.badges.product.section_description'))
                ->schema([
                    CheckboxList::make('shopdock_badges')
                        ->label(__('shopdock.admin.badges.product.field_label'))
                        ->options($badges->mapWithKeys(fn (Badge $badge) => [$badge->id => $badge->label()])->all())
                        ->columns(2),
                ])
                ->columns(1)
                ->collapsible()
                ->visible(fn (): bool => $badges->isNotEmpty()),
            Section::make(__('shopdock.admin.filters.product.section_title'))
                ->description(__('shopdock.admin.filters.product.section_description'))
                ->schema($fields)
                ->columns(1)
                ->collapsible(),
        ]);
    }

    public function beforeFill(array $data): array
    {
        $record = method_exists($this->caller, 'getRecord')
            ? $this->caller->getRecord()
            : null;

        if (! $record instanceof Model) {
            return $data;
        }

        $selected = DB::table('shopdock_filter_value_product as pivot')
            ->join('shopdock_filter_values as value', 'value.id', '=', 'pivot.filter_value_id')
            ->join('shopdock_filter_groups as filter_group', 'filter_group.id', '=', 'value.filter_group_id')
            ->where('pivot.product_id', $record->getKey())
            ->select(['value.filter_group_id', 'value.id as filter_value_id', 'filter_group.selection_mode'])
            ->orderBy('filter_group.position')
            ->orderBy('value.position')
            ->get()
            ->groupBy('filter_group_id')
            ->map(function ($rows) {
                $selectionMode = $rows->first()->selection_mode;
                $ids = $rows->pluck('filter_value_id')->map(fn ($id) => (int) $id)->values()->all();

                return $selectionMode === FilterGroup::SELECTION_SINGLE
                    ? ($ids[0] ?? null)
                    : $ids;
            })
            ->all();

        $data['shopdock_filters'] = $selected;
        $data['shopdock_badges'] = DB::table('shopdock_badge_product')
            ->where('product_id', $record->getKey())
            ->orderBy('badge_id')
            ->pluck('badge_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return $data;
    }

    public function beforeSave(array $data): array
    {
        unset($data['shopdock_filters']);
        unset($data['shopdock_badges']);

        return $data;
    }

    public function afterUpdate(Model $record, array $data): Model
    {
        $existingFilterValues = $record->shopdockFilterValues()
            ->with('filterGroup')
            ->get();
        $existingBadges = $record->shopdockBadges()->get();

        $rawSelections = $data['shopdock_filters'] ?? [];
        $valueMap = FilterValue::query()
            ->select(['id', 'filter_group_id'])
            ->get()
            ->mapWithKeys(fn (FilterValue $value) => [(int) $value->id => (int) $value->filter_group_id]);

        $selectedIds = collect($rawSelections)
            ->flatMap(function (mixed $value, mixed $groupId) use ($valueMap) {
                $groupId = (int) $groupId;

                return collect(is_array($value) ? $value : [$value])
                    ->filter(fn ($id) => filled($id))
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn (int $id) => ($valueMap[$id] ?? null) === $groupId);
            })
            ->unique()
            ->values()
            ->all();

        $selectedBadgeIds = collect($data['shopdock_badges'] ?? [])
            ->filter(fn ($id) => filled($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $record->shopdockFilterValues()->sync($selectedIds);
        $record->shopdockBadges()->sync($selectedBadgeIds);

        $this->logFilterChanges($record, $existingFilterValues, $selectedIds);
        $this->logBadgeChanges($record, $existingBadges, $selectedBadgeIds);

        return $record;
    }

    protected function logFilterChanges(Model $record, $existingValues, array $selectedIds): void
    {
        $oldLabels = $existingValues
            ->map(fn (FilterValue $value) => $this->formatFilterLabel($value))
            ->unique()
            ->values();

        $newLabels = FilterValue::query()
            ->with('filterGroup')
            ->whereIn('id', $selectedIds)
            ->get()
            ->map(fn (FilterValue $value) => $this->formatFilterLabel($value))
            ->unique()
            ->values();

        $added = $newLabels->diff($oldLabels)->values()->all();
        $removed = $oldLabels->diff($newLabels)->values()->all();

        if ($added === [] && $removed === []) {
            return;
        }

        activity()
            ->useLog('lunarpanel')
            ->performedOn($record)
            ->causedBy(Filament::auth()->user())
            ->event('shopdock-filters-update')
            ->withProperties([
                'added' => $added,
                'removed' => $removed,
            ])->log('shopdock-filters-update');
    }

    protected function logBadgeChanges(Model $record, $existingBadges, array $selectedBadgeIds): void
    {
        $oldLabels = $existingBadges
            ->map(fn (Badge $badge) => $badge->label())
            ->unique()
            ->values();

        $newLabels = Badge::query()
            ->whereIn('id', $selectedBadgeIds)
            ->get()
            ->map(fn (Badge $badge) => $badge->label())
            ->unique()
            ->values();

        $added = $newLabels->diff($oldLabels)->values()->all();
        $removed = $oldLabels->diff($newLabels)->values()->all();

        if ($added === [] && $removed === []) {
            return;
        }

        activity()
            ->useLog('lunarpanel')
            ->performedOn($record)
            ->causedBy(Filament::auth()->user())
            ->event('shopdock-badges-update')
            ->withProperties([
                'added' => $added,
                'removed' => $removed,
            ])->log('shopdock-badges-update');
    }

    protected function formatFilterLabel(FilterValue $value): string
    {
        $groupLabel = $value->filterGroup?->label();
        $valueLabel = $value->label();

        if (! filled($groupLabel)) {
            return $valueLabel;
        }

        return "{$groupLabel}: {$valueLabel}";
    }
}
