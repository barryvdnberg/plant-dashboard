<?php

namespace App\Filament\Forms\Components\EnvironmentFields;

use App\Enums\GroundNutrition;
use Filament\Forms\Components\Select;

final class GroundNutritionMinimumSelect
{
    public static function make(): Select
    {
        return Select::make('ground_nutrition_minimum')
            ->label(__('attributes.Ground_nutrition_minimum'))
            ->options(GroundNutrition::class);
    }
}