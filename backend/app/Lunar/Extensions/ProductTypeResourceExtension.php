<?php

namespace App\Lunar\Extensions;

use Lunar\Admin\Support\Extending\ResourceExtension;

class ProductTypeResourceExtension extends ResourceExtension
{
    public function extendTable(\Filament\Tables\Table $table): \Filament\Tables\Table
    {
        return $table;
    }
}
