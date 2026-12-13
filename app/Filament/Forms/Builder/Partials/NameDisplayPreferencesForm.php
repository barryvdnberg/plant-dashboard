<?php

namespace App\Filament\Forms\Builder\Partials;

use App\Enums\NameDisplay;
use App\Enums\NameDisplayGroup;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Arr;

final class NameDisplayPreferencesForm
{
    public static function make(): Section
    {
        return Section::make(__('preferences.names'))
            ->description(__('preferences.names_help'))
            ->schema([
                Select::make('name_display_preference')
                    ->label(__('preferences.global'))
                    ->options(NameDisplay::class)
                    ->required()
                    ->live(),
                Text::make(__('preferences.overrides_help')),
                Fieldset::make(__('preferences.overrides'))
                    ->schema(array_map(static fn (NameDisplayGroup $group): Select => Select::make('name_display_overrides.'.$group->value)
                        ->label($group->getLabel())
                        ->options(NameDisplay::class)
                        ->placeholder(static function (Get $get): string {
                            $display = $get->enum('name_display_preference', NameDisplay::class, isNullable: true);

                            return __('preferences.inherit', ['display' => ($display ?? NameDisplay::Scientific)->getLabel()]);
                        }), NameDisplayGroup::cases())),
            ]);
    }

    public static function normalize(array $data): array
    {
        $data['name_display_overrides'] = array_filter(
            Arr::only($data['name_display_overrides'] ?? [], array_column(NameDisplayGroup::cases(), 'value')),
            static fn ($value): bool => filled($value),
        ) ?: null;

        return $data;
    }
}
