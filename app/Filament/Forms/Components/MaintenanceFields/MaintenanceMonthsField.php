<?php

namespace App\Filament\Forms\Components\MaintenanceFields;

use App\Enums\Month;
use App\Filament\Forms\Components\MatrixField;
use App\Filament\Forms\Components\Tooltip;
use App\Filament\Schemas\Schema;
use App\Filament\Schemas\Schema as HideableSchema;
use App\Filament\Support\FormFieldDependency;
use Filament\Actions\Action;
use Filament\Schemas\Components\Icon;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;

final class MaintenanceMonthsField
{
    public static function make()
    {
        return MatrixField::make('recommendations')
            ->relationship()
            ->label(__('attributes.Recommendation_months'))
            ->columnLabels(Month::class)
            ->layout(12, 1)
            ->size(Size::Large)
            ->belowContent(static fn (MatrixField $component): ?Schema => FormFieldDependency::hasField($component, '../../blooming.months')
                ? self::generateMaintenanceMonthsSchema()
                : null)
            ->afterLabel(Schema::start(Tooltip::make(__('Indicates whether a given month is suitable for applying maintenance tasks, such as pruning.'))));
    }

    private static function generateMaintenanceMonthsSchema(): Schema
    {
        return HideableSchema::start([
            Icon::make(Heroicon::InformationCircle),
            Text::make(__('Create :type based on :name', [
                'type' => __('attributes.recommendation_months'),
                'name' => __('attributes.blooming_months'),
            ])),
            self::generateMaintenanceMonthsAction(),
        ])
            ->visibleJs(<<<'JS'
                !!$get('../../blooming.months')?.length &&
                Object.values($state ?? {}).every(v => v == 0)
            JS);
    }

    private static function generateMaintenanceMonthsAction(): Action
    {
        return Action::make(__('Generate'))
            ->actionJs(<<<'JS'
                const months = Object.values($get('../../blooming.months') ?? {});
                const values = Array.from({ length: 12 }, (_, index) => Number($state?.[index] ?? 0));

                for (const month of months) {
                    const index = Number(month) - 1;

                    if (!Number.isInteger(index) || index < 0 || index >= values.length) {
                        continue;
                    }

                    const previous = (index + values.length - 1) % values.length;
                    const next = (index + 1) % values.length;

                    values[index] = 2;
                    values[previous] = Math.max(values[previous], 1);
                    values[next] = Math.max(values[next], 1);
                }

                $set('recommendations', values);
                JS);
    }
}
