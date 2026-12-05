<?php

namespace App\Filament\Forms\Builder;

use App\Filament\Forms\Builder\Contracts\NameField;
use App\Filament\Forms\Builder\Contracts\ParentField;
use App\Filament\Forms\Components\GardenFields\GardenOwnerSelect;
use App\Filament\Forms\Components\NameInput;
use App\Filament\Forms\Components\WinterHardinessSelect;
use App\Models\Garden;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Facades\Gate;

final class GardenForm extends FormBuilder implements NameField, ParentField
{
    public static function nameField(): Component
    {
        return NameInput::make()
            ->columnSpanFullWhenFieldMissing('user_id');
    }

    public static function parentField(): Component
    {
        return GardenOwnerSelect::make()
            ->visible(fn (): bool => Gate::allows('assignOwner', Garden::class));
    }

    public static function attributeFields(): array
    {
        return [
            WinterHardinessSelect::make()
                ->columnSpanFull()
                ->required(),
        ];
    }
}
