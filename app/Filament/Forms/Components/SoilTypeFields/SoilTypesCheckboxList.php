<?php

namespace App\Filament\Forms\Components\SoilTypeFields;

use App\Models\SoilType;
use App\Support\Query\Enums\SelectMode;
use Filament\Forms\Components\CheckboxList;
use Illuminate\Database\Eloquent\Builder;

final class SoilTypesCheckboxList
{
    public static function make(): CheckboxList
    {
        return CheckboxList::make('soil_types')
            ->label(SoilType::getModelLabel())
            ->relationship('soilTypes', 'name', modifyQueryUsing: function (Builder $query): void {
                // The checkbox shows the localized label and needs the original ID to save the relationship.
                $query
                    ->withLocalization()
                    ->addLocalizationCoalesce(SelectMode::OnlyKeepId);
            })
            ->getOptionLabelFromRecordUsing(fn (SoilType $record): string => $record->_label);
    }
}
