<?php

namespace App\Lunar\Extensions;

use App\Lunar\Filament\Resources\ProductResource\Pages\ListProducts;
use Filament\Forms\Components\Component;
use Filament\Forms\Form;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Lunar\Admin\Support\Extending\ResourceExtension;

class ProductResourceExtension extends ResourceExtension
{
    public function extendForm(Form $form): Form
    {
        $field = $form->getFlatFields(withHidden: true)['product_type_id'] ?? null;
        $tagsField = $form->getFlatFields(withHidden: true)['tags'] ?? null;

        if ($field) {
            $field->hidden();
        }

        if ($tagsField instanceof Component) {
            $tagsField->hidden();
        }

        return $form;
    }

    public function extendPages(array $pages): array
    {
        $pages['index'] = ListProducts::route('/');

        return $pages;
    }

    public function extendTable(Table $table): Table
    {
        $columns = $table->getColumns();

        if (isset($columns['productType.name'])) {
            $columns['productType.name']->hidden();
        }

        $updatedColumns = [];

        foreach ($columns as $name => $column) {
            if ($name === 'variants_sum_stock') {
                $updatedColumns['variants_count'] = TextColumn::make('variants_count')
                    ->counts('variants')
                    ->label(__('shopdock.admin.products.columns.variants_count'))
                    ->alignCenter()
                    ->sortable();
            }

            $updatedColumns[$name] = $column;
        }

        return $table->columns(array_values($updatedColumns));
    }
}
