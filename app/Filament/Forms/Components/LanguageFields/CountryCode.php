<?php

namespace App\Filament\Forms\Components\LanguageFields;

use Filament\Forms\Components\TextInput;

class CountryCode
{
    public static function make(string $name): TextInput
    {
        return TextInput::make($name)
            ->required()
            ->placeholder(__('attributes.country_code'))
            ->mask('aa')
            ->regex('/\A[a-z]{2}\z/')
            ->unique(ignoreRecord: true)
            ->validationMessages([
                'regex' => __('The language code must contain two lowercase letters.'),
            ]);
    }
}