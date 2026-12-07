<?php

namespace App\Filament\Forms\Components\MaintenanceFields;

use App\Enums\MaintenanceDifficulty;
use Filament\Forms\Components\Select;
use App\Filament\Forms\Components\Tooltip;
use Filament\Schemas\Schema;

final class MaintenanceDifficultySelect
{
    public static function make(): Select
    {
        return Select::make('maintenance_difficulty')
            ->label(__('attributes.Maintenance_difficulty'))
            ->options(MaintenanceDifficulty::class)
            ->afterLabel(Schema::start(Tooltip::make(__('How challenging each maintenance moment is.'))));
    }
}