<?php

namespace App\Filament\Forms\Builder\Partials;

use App\Filament\Forms\Components\SoilMoistureSelect;
use App\Filament\Forms\Components\EnvironmentFields;
use App\Filament\Forms\Components\SoilTypeFields\SoilTypesCheckboxList;
use App\Filament\Forms\Components\Tooltip;
use App\Filament\Forms\Components\WinterHardinessSelect;
use Filament\Schemas\Schema;

final class EnvironmentForm
{
    public static function form(): array
    {
        return [
            SoilTypesCheckboxList::make()
                ->columns(3),

            WinterHardinessSelect::make()
                ->afterLabel(Schema::start(Tooltip::make(__('The USDA hardiness zone where this plant can reliably survive winter.')))),

            EnvironmentFields\SunExposureSelect::make(),

            EnvironmentFields\PhRangeSlider::make(),

            EnvironmentFields\GroundNutritionMinimumSelect::make(),

            SoilMoistureSelect::make(),
        ];
    }
}
