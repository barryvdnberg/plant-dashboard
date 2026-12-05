<?php

namespace App\Filament\Forms\Builder;

use App\Filament\Forms\Builder\FormBuilder;
use App\Filament\Forms\Builder\Contracts\NameField;
use App\Filament\Forms\Components\SoilTypeFields;
use App\Filament\Forms\Components\LocalizeRepeater;
use App\Filament\Forms\Components\NameInput;

final class SoilTypeForm extends FormBuilder implements NameField
{
    public static function nameField(): NameInput
    {
        return NameInput::make()
            ->columnSpanFull();
    }

    public static function attributeFields(): array
    {
        return [
            SoilTypeFields\SoilTypeImageUpload::make()
                ->columnSpanFull(),

            LocalizeRepeater::make('localizations')
        ];
    }
}
