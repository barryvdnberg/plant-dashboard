<?php

namespace App\Filament\Forms\Components\EnvironmentFields;

use Filament\Forms\Components\Slider;
use Filament\Forms\Components\Slider\Enums\PipsMode;

final class PhRangeSlider
{
    public const DEFAULT_RANGE = [6, 8];

    public static function make(): Slider
    {
        return Slider::make('ph_range')
            ->label(__('attributes.Ph_range'))
            ->range(minValue: 0, maxValue: 14)
            ->default(self::DEFAULT_RANGE)
            ->decimalPlaces(1)
            ->step(0.5)
            ->tooltips()
            ->pips(PipsMode::Count)
            ->pipsValues(15)
            ->fillTrack([false, true, false]);
    }
}
