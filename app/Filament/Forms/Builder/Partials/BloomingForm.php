<?php

namespace App\Filament\Forms\Builder\Partials;

use App\Filament\Forms\Components\BloomingFields\BloomingMonthsSelect;
use App\Filament\Forms\Components\ColorSelect;
use App\Filament\Forms\Components\Tooltip;
use Filament\Schemas\Schema;

final class BloomingForm
{
    public static function form(): array
    {
        return [
            BloomingMonthsSelect::make()
                ->afterLabel(Schema::start(Tooltip::make(__('Select the months in which this plant typically produces flowers.')))),
            ColorSelect::make('colors'),
        ];
    }
}
