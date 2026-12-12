<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;
use LogicException;

final class FormFieldDependency
{
    public static function hasField(Component $component, string $path, bool $withHidden = false): bool
    {
        return $component->getRootContainer()->getComponentByStatePath(
            $component->resolveRelativeStatePath($path),
            withHidden: $withHidden,
            withAbsoluteStatePath: true,
            skipComponentsChildContainersWhileSearching: [$component],
        ) instanceof Field;
    }

    public static function requireField(Component $component, string $path): void
    {
        // Required fields can live in another tab or wizard step of the same form.
        if (! self::hasField($component, $path, withHidden: true)) {
            $statePath = $component->getStatePath();
            $dependencyPath = $component->resolveRelativeStatePath($path);

            throw new LogicException("Form field [{$statePath}] requires [{$dependencyPath}] in the same schema.");
        }
    }
}
