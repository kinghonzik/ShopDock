<?php

namespace App\Filament\Pages;

use Filament\Navigation\NavigationItem;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Lunar\Admin\Filament\Resources\CollectionResource;
use Lunar\Models\Collection;

class ProductLinesPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'lucide-blocks';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'produktove-rady';

    protected static string $view = 'filament.pages.product-lines-page';

    public function getTitle(): string
    {
        return __('shopdock.admin.product_lines.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('shopdock.admin.product_lines.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('lunarpanel::global.sections.catalog');
    }

    public static function getNavigationItems(): array
    {
        return [
            NavigationItem::make(static::getNavigationLabel())
                ->group(static::getNavigationGroup())
                ->icon(static::getNavigationIcon())
                ->sort(static::getNavigationSort())
                ->badge(static::getNavigationBadge(), color: static::getNavigationBadgeColor())
                ->isActiveWhen(
                    fn (): bool => request()->routeIs(
                        static::getRouteName(),
                        CollectionResource::getRouteBaseName() . '.*'
                    )
                )
                ->url(static::getNavigationUrl()),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Collection::query()->count();
    }

    public static function getNavigationBadgeColor(): string | array | null
    {
        return 'gray';
    }

    public function getSubheading(): string | null
    {
        return __('shopdock.admin.product_lines.subheading');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Collection::query()
                    ->with(['brands:id,name'])
                    ->withCount('products')
            )
            ->recordUrl(
                fn (Collection $record): string => CollectionResource::getUrl('edit', [
                    'record' => $record,
                ])
            )
            ->defaultSort('id')
            ->columns([
                Tables\Columns\TextColumn::make('line_name')
                    ->label(__('shopdock.admin.product_lines.columns.line_name'))
                    ->state(fn (Collection $record): string => (string) $record->translateAttribute('name'))
                    ->searchable(
                        query: function (Builder $query, string $search): Builder {
                            return $query->where('attribute_data', 'like', '%' . $search . '%');
                        }
                    )
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('brands_list')
                    ->label(__('shopdock.admin.product_lines.columns.brands'))
                    ->state(
                        fn (Collection $record): string => $record->brands->pluck('name')->filter()->join(', ') ?: '-'
                    )
                    ->wrap(),
                Tables\Columns\TextColumn::make('description')
                    ->label(__('shopdock.admin.product_lines.columns.description'))
                    ->state(function (Collection $record): string {
                        $description = strip_tags((string) $record->translateAttribute('description'));

                        return Str::of($description)
                            ->squish()
                            ->limit(120)
                            ->value() ?: '-';
                    })
                    ->tooltip(function (Collection $record): ?string {
                        $description = Str::of(strip_tags((string) $record->translateAttribute('description')))
                            ->squish()
                            ->value();

                        return $description !== '' ? $description : null;
                    })
                    ->wrap(),
                Tables\Columns\TextColumn::make('products_count')
                    ->label(__('shopdock.admin.product_lines.columns.products_count'))
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('brand')
                    ->label(__('shopdock.admin.product_lines.filters.brand'))
                    ->relationship('brands', 'name'),
            ])
            ->actions([
                Tables\Actions\Action::make('edit')
                    ->label(__('shopdock.admin.product_lines.actions.edit'))
                    ->icon('lucide-edit')
                    ->url(
                        fn (Collection $record): string => CollectionResource::getUrl('edit', [
                            'record' => $record,
                        ])
                    ),
                Tables\Actions\Action::make('products')
                    ->label(__('shopdock.admin.product_lines.actions.products'))
                    ->icon('lucide-package-search')
                    ->url(
                        fn (Collection $record): string => CollectionResource::getUrl('products', [
                            'record' => $record,
                        ])
                    ),
            ])
            ->bulkActions([])
            ->emptyStateHeading(__('shopdock.admin.product_lines.empty'));
    }
}
