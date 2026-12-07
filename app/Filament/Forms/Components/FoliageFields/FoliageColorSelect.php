<?php

namespace App\Filament\Forms\Components\FoliageFields;

use App\Filament\Forms\Components\ColorSelect;

final class FoliageColorSelect
{
    public static function make(string $tag): ColorSelect
    {
        // Each field uses the same colors relationship with its own pivot tag.
        return ColorSelect::make($tag.'_colors')
            ->pivotData(['tag' => $tag]);
    }
}
