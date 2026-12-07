<?php

namespace App\Filament\Forms\Components\BloomingFields;

use App\Enums\Month;
use App\Filament\Forms\Components\HasManySelect;

final class BloomingMonthsSelect
{
    public static function make(): HasManySelect
    {
        return HasManySelect::make('months')
            ->options(Month::class)
            ->table('months', 'index');
    }
}
