<?php

namespace App\Filament\Forms\Components\PropertiesFields;

use App\Filament\Forms\Components\RelationshipSelect;
use App\Filament\Forms\Components\Tooltip;
use Filament\Schemas\Schema;

final class GardenStylesSelect
{
    public static function make(?string $name)
    {
        return RelationshipSelect::make($name)
            ->relationship('gardenStyles', 'name')
            ->multiple()
            ->preload()
            ->afterLabel(Schema::start(Tooltip::make(__('The types of gardens this plant fits well in.')))); 
    }
}