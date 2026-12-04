<?php

namespace App\Filament\Forms\Builder;

use App\Filament\Forms\Builder\Contracts\NameField;
use App\Filament\Forms\Components\LanguageFields;
use App\Filament\Forms\Components\LocalizeRepeater;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\FusedGroup;

final class LanguageForm extends FormBuilder implements NameField
{
    public static function nameField(): Component
    {
        return FusedGroup::make([
            LanguageFields\CountryCode::make('code')
                ->columnSpan(1),

            LanguageFields\NativeName::make()
                ->columnSpan(9)
        ])
            ->label(__('attributes.Name'))
            ->columns(10)
            ->columnSpanFull();
    }

    public static function attributeFields(): array
    {
        return [
            LanguageFields\EnglishName::make('english_name')
                ->columnSpanFull(),

            LocalizeRepeater::make('localizations')
        ];
    }
}
