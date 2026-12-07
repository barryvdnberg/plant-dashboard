<?php

namespace App\Filament\Forms\Components;

use App\Enums\Moisture;
use Filament\Forms\Components\Select;

final class SoilMoistureSelect
{
    public static function make(): Select
    {
        return Select::make('soil_moisture')
            ->label(__('attributes.Soil_moisture'))
            ->options(Moisture::class);
    }
}