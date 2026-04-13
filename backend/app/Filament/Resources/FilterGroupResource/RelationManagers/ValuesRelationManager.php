<?php

namespace App\Filament\Resources\FilterGroupResource\RelationManagers;

use App\Models\FilterValue;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

class ValuesRelationManager extends RelationManager
{
    protected static string $relationship = 'values';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('shopdock.admin.filters.values.title');
    }

    public function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([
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
                    ->unique(
                        table: FilterValue::class,
                        column: 'handle',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule) => $rule->where('filter_group_id', $this->ownerRecord->id)
                    ),
                Forms\Components\TextInput::make('position')
                    ->label(__('shopdock.admin.filters.fields.position'))
                    ->numeric()
                    ->required()
                    ->default(0),
                Forms\Components\Toggle::make('is_public')
                    ->label(__('shopdock.admin.filters.fields.is_public'))
                    ->default(true),
            ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->recordTitleAttribute('name.cs')
            ->columns([
                Tables\Columns\TextColumn::make('position')
                    ->label(__('shopdock.admin.filters.columns.position'))
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('name.cs')
                    ->label(__('shopdock.admin.filters.columns.value_name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('handle')
                    ->label(__('shopdock.admin.filters.columns.handle'))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('products_count')
                    ->label(__('shopdock.admin.filters.columns.products_count'))
                    ->counts('products')
                    ->alignCenter(),
                Tables\Columns\IconColumn::make('is_public')
                    ->label(__('shopdock.admin.filters.columns.is_public'))
                    ->boolean(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
