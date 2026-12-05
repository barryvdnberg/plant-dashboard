<?php

namespace App\Filament\Forms\Builder;

use App\Filament\Forms\Builder\Contracts\NameField;
use App\Filament\Forms\Builder\Contracts\ParentField;
use App\Filament\Forms\Components\BelongsToSelect;
use App\Filament\Forms\Components\PlantFields;
use App\Filament\Forms\Components\LocalizeRepeater;
use App\Filament\Forms\Components\NameInput;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Components\Group;

final class PlantForm extends FormBuilder implements NameField, ParentField
{
    public static function nameField(): NameInput
    {
        return PlantFields\Name::make()
            ->columnSpanFullWhenFieldMissing('species_id');
    }

    public static function parentField(): BelongsToSelect
    {
        return BelongsToSelect::make('species_id')->withParent();
    }

    public static function attributeFields(): array
    {
        return [
            PlantFields\PlantImageUpload::make()
                ->columnSpanFull(),

            LocalizeRepeater::make('localizations'),
        ];
    }

    public static function getBaseCultivarForm(): Group
    {
        return Group::make(
            CultivarForm::attributeFields()
        )
            ->relationship('baseCultivar')
            ->columnSpanFull();
    }

    public static function getCultivarsForm(): Repeater
    {
        $component = Repeater::make('cultivars')
            ->defaultItems(0)
            ->columnSpanFull()
            ->schema([
                CultivarForm::nameField(),
                ...CultivarForm::attributeFields(),
            ])
            ->relationship('cultivars');

        return $component;
    }

}
