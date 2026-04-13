<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BadgeResource\Pages;
use App\Models\Badge;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class BadgeResource extends Resource
{
    protected static ?string $model = Badge::class;

    protected static ?string $navigationIcon = 'heroicon-o-bookmark';

    protected static ?int $navigationSort = 5;

    public static function getNavigationLabel(): string
    {
        return __('shopdock.admin.badges.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('shopdock.admin.badges.singular_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('shopdock.admin.badges.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('lunarpanel::global.sections.catalog');
    }

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('shopdock.admin.badges.sections.badge'))
                ->schema([
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\TextInput::make('name.cs')
                            ->label(__('shopdock.admin.badges.fields.name_cs'))
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                                if (blank($get('handle')) && filled($state)) {
                                    $set('handle', Str::slug($state));
                                }
                            }),
                        Forms\Components\TextInput::make('name.en')
                            ->label(__('shopdock.admin.badges.fields.name_en')),
                    ]),
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\TextInput::make('handle')
                            ->label(__('shopdock.admin.badges.fields.handle'))
                            ->required()
                            ->maxLength(120)
                            ->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('position')
                            ->label(__('shopdock.admin.badges.fields.position'))
                            ->numeric()
                            ->default(0)
                            ->required(),
                        Forms\Components\Toggle::make('is_public')
                            ->label(__('shopdock.admin.badges.fields.is_public'))
                            ->default(true),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->columns([
                Tables\Columns\TextColumn::make('position')
                    ->label(__('shopdock.admin.badges.columns.position'))
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('name.cs')
                    ->label(__('shopdock.admin.badges.columns.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('handle')
                    ->label(__('shopdock.admin.badges.columns.handle'))
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('products_count')
                    ->label(__('shopdock.admin.badges.columns.products_count'))
                    ->counts('products')
                    ->alignCenter(),
                Tables\Columns\IconColumn::make('is_public')
                    ->label(__('shopdock.admin.badges.columns.is_public'))
                    ->boolean(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('syncDefaults')
                    ->label(__('shopdock.admin.badges.actions.sync_defaults'))
                    ->action(fn () => app(\App\Support\ShopDock\SyncBadgeDefaults::class)->handle()),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBadges::route('/'),
            'create' => Pages\CreateBadge::route('/create'),
            'edit' => Pages\EditBadge::route('/{record}/edit'),
        ];
    }
}
