<?php

namespace App\Filament\Forms\Components\MaintenanceFields;

use App\Enums\Month;
use App\Filament\Forms\Components\MatrixField;
use App\Filament\Forms\Components\Tooltip;
use App\Filament\Schemas\Schema;
use App\Support\ColorTag;
use Filament\Support\Enums\Size;

final class ShorteningMonthsField
{
    public static function make()
    {
        return MatrixField::make('shortening')
            ->layout(12, 1)
            ->label(__('attributes.shortening'))
            ->columnLabels(Month::class)
            ->colors([
                ColorTag::cssClass('White'),
                ColorTag::cssClass('Blue'),
            ])
            ->size(Size::Large)
            ->afterLabel(Schema::start(Tooltip::make(__('Shows which months are suitable for pruning the plant back substantially.'))));
    }
}