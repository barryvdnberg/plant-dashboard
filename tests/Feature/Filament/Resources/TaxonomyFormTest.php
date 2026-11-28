<?php

use App\Filament\Resources\Genera\Pages\CreateGenus;
use App\Filament\Resources\Genera\Pages\EditGenus;
use App\Filament\Resources\Species\Pages\CreateSpecies;
use App\Filament\Resources\Species\Pages\EditSpecies;
use App\Models\Family;
use App\Models\Genus;
use App\Models\Language;
use App\Models\Species;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

beforeEach(function (): void {
    actingAs(User::factory()->admin()->create());
    createRequiredLanguages();
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
});

it('saves and reloads the selected parent and translated name', function (
    string $createPage,
    string $editPage,
    string $model,
    string $parentModel,
    string $parentField,
): void {
    [$originalParent, $newParent] = $parentModel::factory()->count(2)->create();
    $english = Language::whereCode('en')->sole();
    $name = 'Scientific name';

    livewire($createPage)
        ->fillForm([
            'name' => $name,
            $parentField => $originalParent->id,
            'localizations' => [[
                'language_id' => $english->id,
                'field' => 'name',
                'value' => 'Original translated name',
            ]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $record = $model::whereName($name)->sole();
    $translation = $record->localizations()->sole();
    $translationPath = 'localizations.record-'.$translation->id.'.value';

    expect($record->parent->is($originalParent))->toBeTrue()
        ->and($translation->value)->toBe('Original translated name');

    livewire($editPage, ['record' => $record->id])
        ->assertSchemaStateSet([
            $parentField => (string) $originalParent->id,
            $translationPath => 'Original translated name',
        ])
        ->fillForm([
            $parentField => $newParent->id,
            $translationPath => 'Updated translated name',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($record->fresh()->parent->is($newParent))->toBeTrue()
        ->and($record->localizations()->count())->toBe(1)
        ->and($translation->fresh()->value)->toBe('Updated translated name');
})->with([
    'genus' => [CreateGenus::class, EditGenus::class, Genus::class, Family::class, 'family_id'],
    'species' => [CreateSpecies::class, EditSpecies::class, Species::class, Genus::class, 'genus_id'],
]);
