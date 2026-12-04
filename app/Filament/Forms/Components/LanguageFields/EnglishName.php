<?php

namespace App\Filament\Forms\Components\LanguageFields;

use Filament\Forms\Components\TextInput;

class EnglishName
{
    public static function make(string $name): TextInput
    {
        return TextInput::make($name)
            ->label(__('attributes.English_name'))
            ->required();
    }
}