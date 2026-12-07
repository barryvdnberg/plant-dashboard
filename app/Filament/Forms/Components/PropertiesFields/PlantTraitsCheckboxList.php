<?php

namespace App\Filament\Forms\Components\PropertiesFields;

use App\Filament\Forms\Components\ColoredCheckboxList;

final class PlantTraitsCheckboxList
{
    public static function make(?string $name)
    {
        return ColoredCheckboxList::make($name)
            ->label(__('attributes.Plant_traits'))
            ->relationship('traits', 'trait_index')
            ->columns(3)
            ->searchable()
            ->bulkToggleable();
    }
}