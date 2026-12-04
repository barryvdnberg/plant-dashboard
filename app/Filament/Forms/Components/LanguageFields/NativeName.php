<?php

namespace App\Filament\Forms\Components\LanguageFields;

use App\Filament\Forms\Components\NameInput;

class NativeName
{
    public static function make(?string $name = null)
    {
        return NameInput::make($name)
            ->required()
            ->placeholder(__('attributes.native_name'));
    }
}