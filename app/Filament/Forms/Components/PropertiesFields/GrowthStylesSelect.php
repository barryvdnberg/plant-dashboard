<?php

namespace App\Filament\Forms\Components\PropertiesFields;

use App\Enums\GrowthPattern;
use App\Filament\Forms\Components\HasManySelect;

final class GrowthStylesSelect
{
    public static function make(): HasManySelect
    {
        return HasManySelect::make('growth_styles')
            ->label(__('attributes.Growth_styles'))
            ->options(GrowthPattern::class)
            ->table('growthStyles', 'name');
    }
}
