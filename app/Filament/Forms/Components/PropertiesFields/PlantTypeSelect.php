<?php

namespace App\Filament\Forms\Components\PropertiesFields;

use App\Enums\PlantType;
use Filament\Forms\Components\Select;

final class PlantTypeSelect
{
    public static function make(string $name): Select
    {
        return Select::make($name)
            ->label(__('attributes.Plant_type'))
            ->options(PlantType::class);
    }
}