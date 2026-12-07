<?php

namespace App\Filament\Forms\Builder\Partials;

use App\Filament\Forms\Components\MaintenanceFields;

final class MaintenanceForm
{
    public static function form(): array
    {
        return [
            MaintenanceFields\MaintenanceGroupsRepeater::make()
                ->hiddenLabel()
                ->schema(self::getRepeaterContent()),
        ];
    }

    private static function getRepeaterContent(): array
    {
        return [
            MaintenanceFields\WateringNeedsSelect::make()
                ->columnSpanFull(),

            MaintenanceFields\ShorteningMonthsField::make(),

            MaintenanceFields\MaintenanceMonthsField::make(),

            MaintenanceFields\MaintenanceRichToggle::make()
                ->columnSpanFull(),

            MaintenanceFields\MaintenanceDifficultySelect::make()
                ->columnSpanFull()
        ];
    }
}
