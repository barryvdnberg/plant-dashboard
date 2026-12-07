<?php

namespace App\Filament\Forms\Builder\Partials;

use App\Enums\LeafRetention;
use App\Filament\Forms\Components\FoliageFields\FoliageColorSelect;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Group;

final class FoliageForm
{
    public static function form(): array
    {
        return [
            Select::make('retention')
                ->label(__('attributes.Retention'))
                ->options(LeafRetention::class),

            FoliageColorSelect::make('default')
                ->label(__('attributes.Leaf_colors')),

            Checkbox::make('seasonal_color_change')
                ->label(__('attributes.Seasonal_color_change')),

            Group::make([
                FoliageColorSelect::make('spring')
                    ->label(__('attributes.Spring_colors')),

                FoliageColorSelect::make('summer')
                    ->label(__('attributes.Summer_colors')),

                FoliageColorSelect::make('fall')
                    ->label(__('attributes.Fall_colors')),

                FoliageColorSelect::make('winter')
                    ->label(__('attributes.Winter_colors')),
            ])
                ->visibleJs(<<<'JS'
                    $get('seasonal_color_change')
                JS),
        ];
    }
}
