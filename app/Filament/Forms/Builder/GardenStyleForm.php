<?php

namespace App\Filament\Forms\Builder;

use App\Filament\Forms\Builder\Contracts\NameField;
use App\Filament\Forms\Builder\FormBuilder;
use App\Filament\Forms\Components\GardenStyleFields;
use App\Filament\Forms\Components\LocalizeRepeater;
use App\Filament\Forms\Components\NameInput;
use Filament\Schemas\Components\Component;

final class GardenStyleForm extends FormBuilder implements NameField
{
    public static function nameField(): Component
    {
        return NameInput::make();
    }

    public static function attributeFields(): array
    {
        return [
            GardenStyleFields\GardenStyleImageUpload::make()
                ->columnSpanFull(),

            LocalizeRepeater::make('localizations')
        ];  
    }
}
