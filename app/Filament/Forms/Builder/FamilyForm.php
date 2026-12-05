<?php

namespace App\Filament\Forms\Builder;

use App\Filament\Forms\Builder\Contracts\NameField;
use App\Filament\Forms\Builder\FormBuilder;
use App\Filament\Forms\Components\FamilyFields;
use App\Filament\Forms\Components\LocalizeRepeater;
use App\Filament\Forms\Components\NameInput;
use Filament\Schemas\Components\Component;

final class FamilyForm extends FormBuilder implements NameField
{
    public static function nameField(): Component
    {
        return NameInput::make()->columnSpanFull();
    }

    public static function attributeFields(): array
    {
        return [
            FamilyFields\FamilyImageUpload::make()
                ->columnSpanFull(),
            
            LocalizeRepeater::make('localizations')
        ];
    }
}
