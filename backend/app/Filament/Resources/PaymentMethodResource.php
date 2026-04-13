<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentMethodResource\Pages;
use App\Models\PaymentMethod;
use App\Models\ShippingMethod;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PaymentMethodResource extends Resource
{
    protected static ?string $model = PaymentMethod::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?int $navigationSort = 31;

    public static function getNavigationLabel(): string
    {
        return __('shopdock.admin.payment_methods.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('shopdock.admin.payment_methods.singular_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('shopdock.admin.payment_methods.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('lunarpanel::global.sections.settings');
    }

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('shopdock.admin.payment_methods.sections.method'))
                ->schema([
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\TextInput::make('name.cs')
                            ->label(__('shopdock.admin.payment_methods.fields.name_cs'))
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                                if (blank($get('handle')) && filled($state)) {
                                    $set('handle', Str::slug($state));
                                }
                            }),
                        Forms\Components\TextInput::make('name.en')
                            ->label(__('shopdock.admin.payment_methods.fields.name_en')),
                    ]),
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\Textarea::make('description.cs')
                            ->label(__('shopdock.admin.payment_methods.fields.description_cs'))
                            ->rows(3),
                        Forms\Components\Textarea::make('description.en')
                            ->label(__('shopdock.admin.payment_methods.fields.description_en'))
                            ->rows(3),
                    ]),
                    Forms\Components\Grid::make(4)->schema([
                        Forms\Components\TextInput::make('handle')
                            ->label(__('shopdock.admin.payment_methods.fields.handle'))
                            ->required()
                            ->maxLength(120)
                            ->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('price')
                            ->label(__('shopdock.admin.payment_methods.fields.price'))
                            ->numeric()
                            ->default(0)
                            ->prefix('Kč')
                            ->required(),
                        Forms\Components\TextInput::make('position')
                            ->label(__('shopdock.admin.payment_methods.fields.position'))
                            ->numeric()
                            ->default(0)
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label(__('shopdock.admin.payment_methods.fields.is_active'))
                            ->default(true),
                    ]),
                ]),
            Forms\Components\Section::make(__('shopdock.admin.payment_methods.sections.instructions'))
                ->schema([
                    Forms\Components\RichEditor::make('instructions.cs')
                        ->label(__('shopdock.admin.payment_methods.fields.instructions_cs'))
                        ->toolbarButtons([
                            'bold',
                            'italic',
                            'underline',
                            'bulletList',
                            'orderedList',
                            'link',
                        ]),
                    Forms\Components\RichEditor::make('instructions.en')
                        ->label(__('shopdock.admin.payment_methods.fields.instructions_en'))
                        ->toolbarButtons([
                            'bold',
                            'italic',
                            'underline',
                            'bulletList',
                            'orderedList',
                            'link',
                        ]),
                ]),
            Forms\Components\Section::make(__('shopdock.admin.payment_methods.sections.shipping'))
                ->schema([
                    Forms\Components\CheckboxList::make('shippingMethods')
                        ->label(__('shopdock.admin.payment_methods.fields.shipping_methods'))
                        ->relationship(
                            name: 'shippingMethods',
                            titleAttribute: 'id',
                            modifyQueryUsing: fn ($query) => $query->orderBy('position')->orderBy('id')
                        )
                        ->getOptionLabelFromRecordUsing(fn (ShippingMethod $record): string => $record->label())
                        ->columns(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->columns([
                Tables\Columns\TextColumn::make('position')
                    ->label(__('shopdock.admin.payment_methods.columns.position'))
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('name.cs')
                    ->label(__('shopdock.admin.payment_methods.columns.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('handle')
                    ->label(__('shopdock.admin.payment_methods.columns.handle'))
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('price')
                    ->label(__('shopdock.admin.payment_methods.columns.price'))
                    ->money('CZK')
                    ->sortable(),
                Tables\Columns\TextColumn::make('shipping_methods_count')
                    ->label(__('shopdock.admin.payment_methods.columns.shipping_methods_count'))
                    ->counts('shippingMethods')
                    ->alignCenter(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('shopdock.admin.payment_methods.columns.is_active'))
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentMethods::route('/'),
            'create' => Pages\CreatePaymentMethod::route('/create'),
            'edit' => Pages\EditPaymentMethod::route('/{record}/edit'),
        ];
    }
}
