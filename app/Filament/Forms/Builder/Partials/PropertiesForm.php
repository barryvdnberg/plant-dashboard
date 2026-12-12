<?php

namespace App\Filament\Forms\Builder\Partials;

use App\Enums\PlantType;
use App\Filament\Forms\Components\ColoredCheckboxList;
use App\Filament\Forms\Components\PropertiesFields;
use App\Filament\Forms\Components\RelationshipSelect;
use App\Filament\Forms\Components\Tooltip;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

final class PropertiesForm
{
    public static function form(): array
    {
        return [
            PropertiesFields\PlantTypeSelect::make('plant_type'),

            // The maintenance tab uses the current selection to offer growth-specific groups.
            PropertiesFields\GrowthStylesSelect::make()
                ->live()
                ->partiallyRenderComponentsAfterStateUpdated(['../maintenance']),

            PropertiesFields\GardenStylesSelect::make('garden_styles'),

            PropertiesFields\PlantTraitsCheckboxList::make('plant_traits'),
        ];
    }
}
