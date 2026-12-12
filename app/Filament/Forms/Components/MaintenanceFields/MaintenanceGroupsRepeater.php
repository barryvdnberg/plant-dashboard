<?php

namespace App\Filament\Forms\Components\MaintenanceFields;

use App\Enums\GrowthPattern;
use App\Filament\Forms\Components\TabRepeater;
use App\Filament\Support\FormFieldDependency;
use Closure;
use Filament\Schemas\Components\Utilities\Get;

final class MaintenanceGroupsRepeater extends TabRepeater
{
    private const GROWTH_STYLES_PATH = 'properties.growth_styles';

    public static function getDefaultName(): string
    {
        return 'maintenance';
    }

    public function setUp(): void
    {
        parent::setUp();

        $this->label(__('sections.maintenance'))
            ->relationship()
            ->loadStateFromRelationshipsUsing(self::loadMaintenance(...))
            ->options(GrowthPattern::class)
            ->disableOptionWhen(static fn (Get $get, mixed $value): bool => ! self::isEnabledGroup($value, $get->array(self::GROWTH_STYLES_PATH)))
            ->keyFieldName('group')
            ->default([['group' => GrowthPattern::DEFAULT->value]])
            ->required()
            ->rule('array')
            ->rule(self::maintenanceGroupsRule(...))
            ->itemDeletable(static fn (array $item): bool => ($item['group'] ?? null) !== GrowthPattern::DEFAULT->value)
            ->itemEditable(static fn (array $item): bool => ($item['group'] ?? null) !== GrowthPattern::DEFAULT->value)
            ->cloneable();
    }

    public function callAfterStateHydrated(): static
    {
        FormFieldDependency::requireField($this, self::GROWTH_STYLES_PATH);

        return parent::callAfterStateHydrated();
    }

    private static function loadMaintenance(TabRepeater $component): void
    {
        // Saved rows replace the repeater's default state on edit, so older cultivars may need an unsaved default tab.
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
        $growthStyles = $get->array(self::GROWTH_STYLES_PATH);

        // Laravel passes the field path first, even though this rule doesn't read it.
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
