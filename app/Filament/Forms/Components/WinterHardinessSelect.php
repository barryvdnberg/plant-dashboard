<?php

namespace App\Filament\Forms\Components;

use App\Enums\HardinessZone;
use Filament\Forms\Components\Select;

final class WinterHardinessSelect
{
    public static function make(): Select
    {
        return Select::make('winter_hardiness')
            ->label(__('attributes.Winter_hardiness'))
            ->options(HardinessZone::class);
    }
}
