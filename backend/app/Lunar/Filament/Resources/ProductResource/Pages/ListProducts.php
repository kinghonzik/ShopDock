<?php

namespace App\Lunar\Filament\Resources\ProductResource\Pages;

use Filament\Actions;
use Filament\Forms\Components\Grid;
use Illuminate\Database\Eloquent\Model;
use Lunar\Admin\Filament\Resources\ProductResource;
use Lunar\Models\ProductType;

class ListProducts extends \Lunar\Admin\Filament\Resources\ProductResource\Pages\ListProducts
{
    public static function createActionFormInputs(): array
    {
        return [
            Grid::make(2)->schema([
                ProductResource::getBaseNameFormComponent(),
            ]),
            Grid::make(2)->schema([
                ProductResource::getSkuFormComponent(),
                ProductResource::getBasePriceFormComponent(),
            ]),
        ];
    }

    protected function getDefaultHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->createAnother(false)->form(
                static::createActionFormInputs()
            )->using(
                fn (array $data, string $model) => static::createRecord($data, $model)
            )->successRedirectUrl(fn (Model $record): string => ProductResource::getUrl('edit', [
                'record' => $record,
            ])),
        ];
    }

    public static function createRecord(array $data, string $model): Model
    {
        $data['product_type_id'] = ProductType::query()->value('id');

        return parent::createRecord($data, $model);
    }
}
