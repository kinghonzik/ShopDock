<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FilterGroupResource\Pages;
use App\Filament\Resources\FilterGroupResource\RelationManagers\ValuesRelationManager;
use App\Models\FilterGroup;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class FilterGroupResource extends Resource
{
    protected static ?string $model = FilterGroup::class;

    protected static ?string $navigationIcon = 'heroicon-o-funnel';

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('shopdock.admin.filters.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('shopdock.admin.filters.singular_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('shopdock.admin.filters.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('lunarpanel::global.sections.catalog');
    }

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('shopdock.admin.filters.sections.group'))
                ->schema([
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\TextInput::make('name.cs')
                            ->label(__('shopdock.admin.filters.fields.name_cs'))
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                                if (blank($get('handle')) && filled($state)) {
                                    $set('handle', Str::slug($state));
                                }
                            }),
                        Forms\Components\TextInput::make('name.en')
                            ->label(__('shopdock.admin.filters.fields.name_en')),
                    ]),
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\TextInput::make('handle')
                            ->label(__('shopdock.admin.filters.fields.handle'))
                            ->required()
                            ->maxLength(120)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Select::make('selection_mode')
                            ->label(__('shopdock.admin.filters.fields.selection_mode'))
                            ->options(FilterGroup::selectionModeOptions())
                            ->required()
                            ->default(FilterGroup::SELECTION_MULTIPLE)
                            ->native(false),
                        Forms\Components\TextInput::make('position')
                            ->label(__('shopdock.admin.filters.fields.position'))
                            ->numeric()
                            ->default(0)
                            ->required(),
                    ]),
                    Forms\Components\Toggle::make('is_public')
                        ->label(__('shopdock.admin.filters.fields.is_public'))
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->columns([
                Tables\Columns\TextColumn::make('position')
                    ->label(__('shopdock.admin.filters.columns.position'))
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('name.cs')
                    ->label(__('shopdock.admin.filters.columns.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('handle')
                    ->label(__('shopdock.admin.filters.columns.handle'))
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('selection_mode')
                    ->label(__('shopdock.admin.filters.columns.selection_mode'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => FilterGroup::selectionModeOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => $state === FilterGroup::SELECTION_SINGLE ? 'info' : 'primary'),
                Tables\Columns\TextColumn::make('values_count')
                    ->label(__('shopdock.admin.filters.columns.values_count'))
                    ->counts('values')
                    ->alignCenter(),
                Tables\Columns\IconColumn::make('is_public')
                    ->label(__('shopdock.admin.filters.columns.is_public'))
                    ->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ValuesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFilterGroups::route('/'),
            'create' => Pages\CreateFilterGroup::route('/create'),
            'edit' => Pages\EditFilterGroup::route('/{record}/edit'),
        ];
    }
}
