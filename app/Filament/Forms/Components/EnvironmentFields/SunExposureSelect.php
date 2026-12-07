<?php

namespace App\Filament\Forms\Components\EnvironmentFields;

use App\Enums\SunExposure;
use App\Filament\Forms\Components\HasManySelect;

final class SunExposureSelect
{
    public static function make(): HasManySelect
    {
        return HasManySelect::make('sun_exposures')
            ->label(__('attributes.Sun_exposure'))
            ->options(SunExposure::class)
            ->table(name: 'sunExposures', valueColumn: 'value');
    }
}
