<?php

namespace App\Filament\Forms\Components\MaintenanceFields;

use Filament\Forms\Components\Toggle;
use App\Filament\Forms\Components\Tooltip;
use Filament\Schemas\Schema;

final class MaintenanceRichToggle
{
    public static function make(): Toggle
    {
        return Toggle::make('maintenance_rich')
            ->label(__('attributes.Maintenance_rich'))
            ->afterLabel(Schema::start(Tooltip::make(__('Indicates whether this plant requires frequent care throughout the year.'))));
    }
}