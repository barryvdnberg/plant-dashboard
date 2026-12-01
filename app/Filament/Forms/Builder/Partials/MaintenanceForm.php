<?php

namespace App\Filament\Forms\Builder\Partials;

use App\Enums\GrowthPattern;
use App\Enums\IntensityLevel;
use App\Enums\MaintenanceDifficulty;
use App\Enums\Month;
use App\Filament\Forms\Components\MatrixField;
use App\Filament\Forms\Components\TabRepeater;
use App\Filament\Forms\Components\Tooltip;
use App\Filament\Schemas\Schema as HideableSchema;
use App\Support\ColorTag;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Icon;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;

final class MaintenanceForm
{
    public static function form(): array
    {
        return [
            TabRepeater::make('maintenance')
                ->label(__('sections.maintenance'))
                ->hiddenLabel()
                ->relationship()
                ->loadStateFromRelationshipsUsing(self::loadMaintenance(...))
                ->options(GrowthPattern::class)
                ->disableOptionWhen(static fn (Get $get, mixed $value): bool => ! self::isEnabledGroup($value, $get->array('properties.growth_styles')))
                ->keyFieldName('group')
                ->default([['group' => GrowthPattern::DEFAULT->value]])
                ->required()
                ->rule('array')
                ->rule(self::maintenanceGroupsRule(...))
                ->schema(self::getRepeaterContent())
                ->cloneable()
                ->itemDeletable(static fn (array $item): bool => ($item['group'] ?? null) !== GrowthPattern::DEFAULT->value)
                ->itemEditable(static fn (array $item): bool => ($item['group'] ?? null) !== GrowthPattern::DEFAULT->value),
        ];
    }

    private static function getRepeaterContent(): array
    {
        return [
            Select::make('watering_needs')
                ->label(__('attributes.Watering_needs'))
                ->options(IntensityLevel::class)
                ->columnSpanFull(),

            MatrixField::make('shortening')
                ->layout(12, 1)
                ->label(__('attributes.shortening'))
                ->columnLabels(Month::class)
                ->colors([
                    ColorTag::cssClass('White'),
                    ColorTag::cssClass('Blue')
                ])
                ->size(Size::Large)
                ->afterLabel(Schema::start(Tooltip::make(__('Shows which months are suitable for pruning the plant back substantially.')))),

            MatrixField::make('recommendations')
                ->relationship()
                ->label(__('attributes.Recommendation_months'))
                ->columnLabels(Month::class)
                ->layout(12, 1)
                ->size(Size::Large)
                ->belowContent(self::generateMaintenanceMonthsSchema())
                ->afterLabel(Schema::start(Tooltip::make(__('Indicates whether a given month is suitable for applying maintenance tasks, such as pruning.')))),
                
            Toggle::make('maintenance_rich')
                ->label(__('attributes.Maintenance_rich'))
                ->columnSpanFull()
                ->afterLabel(Schema::start(Tooltip::make(__('Indicates whether this plant requires frequent care throughout the year.')))),

            Select::make('difficulty')
                ->label(__('attributes.Maintenance_difficulty'))
                ->options(MaintenanceDifficulty::class)
                ->columnSpanFull()
                ->afterLabel(Schema::start(Tooltip::make(__('How challenging each maintenance moment is.')))),
        ];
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

    private static function loadMaintenance(TabRepeater $component): void
    {
        // Usual relationship loading. On edit, saved rows replace the
        // repeater's default state, so older cultivars may need an unsaved default tab.
        $component->clearCachedExistingRecords();
        $component->fillFromRelationship();

        $items = $component->getRawState();

        if (! in_array(GrowthPattern::DEFAULT->value, array_column($items, 'group'), true)) {
            $items[$component->generateUuid() ?? count($items)] = ['group' => GrowthPattern::DEFAULT->value];
            $component->state($items);
        }
    }

    private static function maintenanceGroupsRule(Get $get): Closure
    {
        $growthStyles = $get->array('properties.growth_styles');

        // Keep the first parameter because its passed before the value and failure callback.
        return static function (string $_attribute, mixed $value, Closure $fail) use ($growthStyles): void {
            if (! is_array($value)) {
                return;
            }

            $groups = [];

            foreach ($value as $item) {
                $group = $item['group'] ?? null;

                if (! self::isEnabledGroup($group, $growthStyles)) {
                    $fail(__('Each maintenance group must be the default or match a selected growth style.'));

                    return;
                }

                if (isset($groups[$group])) {
                    $fail(__('Each maintenance group can appear only once.'));

                    return;
                }

                $groups[$group] = true;
            }

            if (! isset($groups[GrowthPattern::DEFAULT->value])) {
                $fail(__('The default maintenance group is required.'));
            }
        };
    }

    private static function isEnabledGroup(mixed $value, array $growthStyles): bool
    {
        $group = is_string($value) ? GrowthPattern::tryFrom($value) : null;

        return $group !== null && (
            $group === GrowthPattern::DEFAULT ||
            in_array($group->value, $growthStyles, true) ||
            in_array($group, $growthStyles, true)
        );
    }
}
