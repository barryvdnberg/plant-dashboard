<?php

use App\Filament\Resources\Localizables\LocalizableResource;
use App\Filament\Resources\Localizables\Pages\EditLocalizable;
use App\Filament\Resources\Localizables\Pages\ListLocalizables;
use App\Models\Family;
use App\Models\Language;
use App\Models\Plant;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

beforeEach(function (): void {
    actingAs(User::factory()->admin()->create());
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
    $this->english = Language::factory()->create(['code' => 'en']);
});

it('only exposes editing existing translations in the standalone resource', function (): void {
    $this->get(LocalizableResource::getUrl(panel: 'admin').'/create')->assertNotFound();

    livewire(ListLocalizables::class)
        ->assertActionDoesNotExist('create')
        ->assertTableActionDoesNotExist('create')
        ->assertTableBulkActionDoesNotExist('delete');
});

it('keeps the target guarded when filling translation attributes', function (): void {
    $family = Family::factory()->create();
    $translation = $family->localizations()->create([
        'language_id' => $this->english->id,
        'field' => 'name',
        'value' => 'Rose family',
    ]);

    $translation->fill([
        'localizable_type' => Plant::class,
        'localizable_id' => $family->id + 1,
        'value' => 'Updated name',
    ])->save();

    $translation->refresh();
    expect($translation->localizable_type)->toBe($family->getMorphClass())
        ->and($translation->localizable_id)->toBe($family->id)
        ->and($translation->value)->toBe('Updated name');
});

it('rejects changing an existing translation to a missing language', function (): void {
    $family = Family::factory()->create();
    $translation = $family->localizations()->create([
        'language_id' => $this->english->id,
        'field' => 'name',
        'value' => 'Rose family',
    ]);

    livewire(EditLocalizable::class, ['record' => $translation->id])
        ->fillForm(['language_id' => $this->english->id + 1, 'value' => 'New name'])
        ->call('save')
        ->assertHasFormErrors(['language_id' => 'in']);

    expect($translation->fresh()->language_id)->toBe($this->english->id)
        ->and($translation->fresh()->value)->toBe('Rose family');
});

it('edits the current translation and normalizes its legacy null field', function (): void {
    $family = Family::factory()->create();
    $translation = $family->localizations()->create([
        'language_id' => $this->english->id,
        'field' => null,
        'value' => 'Old name',
    ]);

    livewire(EditLocalizable::class, ['record' => $translation->id])
        ->fillForm(['value' => 'Updated name'])
        ->call('save')
        ->assertHasNoFormErrors();

    $translation->refresh();
    expect($translation->field)->toBe('name')
        ->and($translation->value)->toBe('Updated name');
});

it('rejects duplicate names including legacy blank fields on the saved target', function (?string $field): void {
    $family = Family::factory()->create();
    $plant = Plant::factory()->create(['species_id' => null]);
    $name = $family->localizations()->create([
        'language_id' => $this->english->id,
        'field' => $field,
        'value' => 'Rose family',
    ]);
    $description = $family->localizations()->create([
        'language_id' => $this->english->id,
        'field' => 'description',
        'value' => 'Original description',
    ]);

    livewire(EditLocalizable::class, ['record' => $description->id])
        ->fillForm(['field' => 'name', 'value' => 'Duplicate name'])
        ->set('data.id', $name->id)
        ->set('data.localizable_type', Plant::class)
        ->set('data.localizable_id', $plant->id)
        ->call('save')
        ->assertHasFormErrors(['language_id' => 'unique']);

    livewire(EditLocalizable::class, ['record' => $description->id])
        ->fillForm(['value' => 'Updated description'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($description->fresh()->field)->toBe('description')
        ->and($description->fresh()->value)->toBe('Updated description')
        ->and($name->fresh()->value)->toBe('Rose family');
})->with(['explicit name' => ['name'], 'null field' => [null], 'empty field' => ['']]);

it('locks the target during edits and still allows changing the language and text', function (): void {
    $family = Family::factory()->create();
    $plant = Plant::factory()->create(['id' => $family->id + 1, 'species_id' => null]);
    $dutch = Language::factory()->create(['code' => 'nl']);
    $translation = $family->localizations()->create([
        'language_id' => $this->english->id,
        'field' => 'name',
        'value' => 'Rose family',
    ]);
    $englishPlantName = $plant->localizations()->create([
        'language_id' => $this->english->id,
        'field' => 'name',
        'value' => 'English plant name',
    ]);

    livewire(EditLocalizable::class, ['record' => $translation->id])
        ->assertFormFieldDoesNotExist('localizable_type')
        ->assertFormFieldDoesNotExist('localizable_id')
        ->assertActionDoesNotExist('delete')
        ->fillForm([
            'language_id' => $dutch->id,
            'value' => 'Dutch family name',
        ])
        ->set('data.localizable_type', Plant::class)
        ->set('data.localizable_id', $plant->id)
        ->call('save')
        ->assertHasNoFormErrors();

    $translation->refresh();
    expect($translation->localizable->is($family))->toBeTrue()
        ->and($translation->language_id)->toBe($dutch->id)
        ->and($translation->value)->toBe('Dutch family name')
        ->and($englishPlantName->fresh()->value)->toBe('English plant name');
});
