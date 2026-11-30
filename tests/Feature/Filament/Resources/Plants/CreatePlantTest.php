<?php

use App\Enums\GrowthPattern;
use App\Enums\HardinessZone;
use App\Enums\Month;
use App\Filament\Resources\Plants\Pages\CreatePlant;
use App\Filament\Resources\Plants\Pages\EditPlant;
use App\Models\Plant;
use App\Models\Species;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Livewire\livewire;

beforeEach(function (): void {
    actingAs(User::factory()->admin()->create());

    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
});

it('creates a plant', function (): void {
    createRequiredLanguages();

    $species = Species::factory()->create();
    $name = 'Test botanical plant';

    livewire(CreatePlant::class)
        ->fillForm([
            'species_id' => $species->getKey(),
            'name' => $name,
            'image_paths' => [],
            'localizations' => [],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas(Plant::class, [
        'species_id' => $species->getKey(),
        'name' => $name,
    ]);
});

it('requires a plant name', function (): void {
    createRequiredLanguages();

    livewire(CreatePlant::class)
        ->fillForm([
            'name' => null,
            'image_paths' => [],
            'localizations' => [],
        ])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required']);
});

it('generates the plant name from the selected species', function (): void {
    createRequiredLanguages();
    $species = Species::factory()->create(['genus_id' => null, 'name' => 'officinalis']);

    livewire(CreatePlant::class)
        ->fillForm(['species_id' => $species->getKey()])
        ->callAction(TestAction::make('generate')->schemaComponent('name'))
        ->assertSchemaStateSet(['name' => $species->name]);
});

it('saves base details and a named cultivar through all steps of the plant wizard', function (): void {
    createRequiredLanguages();
    $species = Species::factory()->create();

    $page = livewire(CreatePlant::class)
        ->assertWizardCurrentStep(1)
        ->fillForm([
            'species_id' => $species->id,
            'name' => $species->scientific_name,
            'localizations' => [],
        ])
        ->goToNextWizardStep()
        ->assertHasNoFormErrors()
        ->assertWizardCurrentStep(2)
        ->fillForm([
            'baseCultivar.properties.growth_styles' => [GrowthPattern::SHRUB->value],
            'baseCultivar.environment.winter_hardiness' => HardinessZone::ZONE_5->value,
            'baseCultivar.blooming.months' => [Month::MAY->value],
        ])
        ->set('data.baseCultivar.maintenance.shrub-group', ['group' => GrowthPattern::SHRUB->value])
        ->goToWizardStep(3)
        ->assertHasNoFormErrors()
        ->assertWizardCurrentStep(3)
        ->callAction(TestAction::make('add')->schemaComponent('cultivars'));

    $item = array_key_last($page->get('data.cultivars'));
    $page->fillForm(["cultivars.{$item}.name" => 'Summer Glow'])
        ->callAction(TestAction::make('getBaseCultivarReference')->schemaComponent('cultivars'), arguments: ['item' => $item])
        ->assertHasNoActionErrors()
        ->assertSchemaStateSet([
            "cultivars.{$item}.name" => 'Summer Glow',
            "cultivars.{$item}.environment.winter_hardiness" => HardinessZone::ZONE_5->value,
        ])
        ->fillForm([
            "cultivars.{$item}.environment.winter_hardiness" => HardinessZone::ZONE_8->value,
            "cultivars.{$item}.blooming.months" => [Month::JULY->value],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $plant = Plant::whereBelongsTo($species)->sole();
    $base = $plant->baseCultivar()->sole();
    $cultivar = $plant->cultivars()->sole();

    expect($base->name)->toBeNull()
        ->and($base->properties->growthStyles()->sole()->name)->toBe(GrowthPattern::SHRUB->value)
        ->and($base->environment->winter_hardiness)->toBe(HardinessZone::ZONE_5)
        ->and($base->blooming->months()->sole()->index)->toBe(Month::MAY->value)
        ->and($base->maintenance()->orderBy('group')->pluck('group')->all())->toBe([GrowthPattern::DEFAULT, GrowthPattern::SHRUB])
        ->and($cultivar->name)->toBe('Summer Glow')
        ->and($cultivar->environment->winter_hardiness)->toBe(HardinessZone::ZONE_8)
        ->and($cultivar->blooming->months()->sole()->index)->toBe(Month::JULY->value)
        ->and($cultivar->maintenance()->orderBy('group')->pluck('group')->all())->toBe([GrowthPattern::DEFAULT, GrowthPattern::SHRUB]);

    livewire(EditPlant::class, ['record' => $plant->id])
        ->fillForm(['baseCultivar.blooming.months' => [Month::JUNE->value]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($plant->baseCultivar()->sole()->id)->toBe($base->id)
        ->and($base->blooming->months()->sole()->index)->toBe(Month::JUNE->value)
        ->and($cultivar->blooming->months()->sole()->index)->toBe(Month::JULY->value);
});

it('requires a default maintenance group for the base cultivar when saving a plant', function (): void {
    createRequiredLanguages();
    $plant = Plant::factory()->create();
    $base = $plant->baseCultivar()->create();
    $default = $base->maintenance()->create(['group' => GrowthPattern::DEFAULT]);

    livewire(EditPlant::class, ['record' => $plant->id])
        ->set('data.baseCultivar.maintenance', [])
        ->call('save')
        ->assertHasFormErrors(['baseCultivar.maintenance']);

    expect($base->maintenance()->sole()->id)->toBe($default->id);
});
