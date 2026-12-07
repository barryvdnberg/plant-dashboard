<?php

namespace App\Filament\Forms\Components\MaintenanceFields;

use App\Enums\IntensityLevel;
use Filament\Forms\Components\Select;

final class WateringNeedsSelect
{
    public static function make()
    {
        return Select::make('watering_needs')
            ->label(__('attributes.Watering_needs'))
            ->options(IntensityLevel::class);
    }
}