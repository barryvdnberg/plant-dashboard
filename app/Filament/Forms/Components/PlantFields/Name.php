<?php

namespace App\Filament\Forms\Components\PlantFields;

use App\Filament\Forms\Components\NameInput;
use App\Filament\Schemas\Schema as HideableSchema;
use App\Filament\Support\FormFieldDependency;
use App\Models\Species;
use Filament\Actions\Action;
use Filament\Schemas\Components\Icon;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Name
{
    public static function make(): NameInput
    {
        return NameInput::make()
            ->belowContent(static fn (NameInput $component): ?Schema => FormFieldDependency::hasField($component, 'species_id')
                ? self::generateNameSchema()
                : null);
    }

    private static function generateNameSchema(): Schema
    {
        return HideableSchema::end([
            Icon::make(Heroicon::InformationCircle),
            Text::make(__('Create :type based on :name', [
                'type' => __('attributes.name'),
                'name' => __('attributes.species'),
            ])),
            self::generateNameAction(),
        ])
            ->visibleJs(<<<'JS'
                !!$get('species_id') && !$get('name')
            JS);
    }

    private static function generateNameAction(): Action
    {
        return Action::make('generate')
            ->label(__('Generate'))
            ->action(function (Set $set, Get $get): void {
                $species = Species::find($get->string('species_id', isNullable: true));

                if (! $species) {
                    return;
                }

                if ($species->genus) {
                    $set('name', $species?->genus->name.' '.$species?->name);
                } else {
                    $set('name', $species?->name);
                }
            });
    }
}
