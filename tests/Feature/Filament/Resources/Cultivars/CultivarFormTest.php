<?php

use App\Enums\GroundNutrition;
use App\Enums\GrowthPattern;
use App\Enums\HardinessZone;
use App\Enums\IntensityLevel;
use App\Enums\LeafRetention;
use App\Enums\MaintenanceDifficulty;
use App\Enums\Moisture;
use App\Enums\Month;
use App\Enums\PlantTrait;
use App\Enums\PlantType;
use App\Enums\SunExposure;
use App\Filament\Resources\Cultivars\Pages\CreateCultivar;
use App\Filament\Resources\Cultivars\Pages\EditCultivar;
use App\Models\Color;
use App\Models\GardenStyle;
use App\Models\Language;
use App\Models\Plant;
use App\Models\SoilType;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

beforeEach(function (): void {
    actingAs(User::factory()->admin()->create());
    createRequiredLanguages();
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
});

it('parses and persists a complete cultivar payload and reloads the saved fields', function (): void {
    config(['filament.default_filesystem_disk' => 'public', 'livewire.temporary_file_upload.disk' => 'local']);
    Storage::fake('local');
    $disk = Storage::fake('public');
    $image = UploadedFile::fake()->createWithContent('cultivar.png', file_get_contents(base_path('tests/Fixtures/Files/landscape.png')));
    $plant = Plant::factory()->create();
    $english = Language::whereCode('en')->sole();
    $pink = Color::factory()->create(['name' => 'Pink']);
    $green = Color::factory()->create(['name' => 'Green']);
    $bronze = Color::factory()->create(['name' => 'Bronze']);
    $orange = Color::factory()->create(['name' => 'Orange']);
    $silver = Color::factory()->create(['name' => 'Silver']);
    $gardenStyle = GardenStyle::factory()->create();
    $soil = SoilType::factory()->create();
    $recommendations = [1, 2, 1, ...array_fill(0, 9, 0)];
    $shortening = [...array_fill(0, 11, 0), 1];

    livewire(CreateCultivar::class)
        ->fillForm([
            'plant_id' => (string) $plant->id,
            'name' => '  Spring Glow  ',
            'image_paths' => [$image],
            'colors' => [(string) $pink->id],
            'properties' => [
                'plant_type' => PlantType::SHRUB->value,
                'growth_styles' => [GrowthPattern::SHRUB->value],
                'garden_styles' => [(string) $gardenStyle->id],
                'plant_traits' => [(string) PlantTrait::HAS_SCENT->value],
            ],
            'foliage' => [
                'retention' => LeafRetention::DECIDUOUS->value,
                'seasonal_color_change' => true,
                'default_colors' => [(string) $green->id],
                'spring_colors' => [(string) $bronze->id],
                'summer_colors' => [(string) $pink->id],
                'fall_colors' => [(string) $orange->id],
                'winter_colors' => [(string) $silver->id],
            ],
            'environment' => [
                'soil_types' => [(string) $soil->id],
                'winter_hardiness' => (string) HardinessZone::ZONE_6->value,
                'sun_exposures' => [SunExposure::SUN->value],
                'ph_range' => [5.5, 7.5],
                'ground_nutrition_minimum' => GroundNutrition::DECENT->value,
                'soil_moisture' => Moisture::DAMP->value,
            ],
            'blooming' => [
                'months' => [(string) Month::APRIL->value, (string) Month::MAY->value],
                'colors' => [(string) $pink->id],
            ],
            'maintenance' => [[
                'group' => GrowthPattern::DEFAULT->value,
                'watering_needs' => IntensityLevel::LOW->value,
                'maintenance_rich' => true,
                'difficulty' => MaintenanceDifficulty::BEGINNER->value,
                'shortening' => array_map('strval', $shortening),
                'recommendations' => array_map('strval', $recommendations),
            ]],
            'localizations' => [[
                'language_id' => (string) $english->id,
                'field' => 'name',
                'value' => 'Spring Glow azalea',
                'synonyms' => 'Early Glow',
            ]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $cultivar = $plant->cultivars()->sole();
    $maintenance = $cultivar->maintenance()->sole();
    $translation = $cultivar->localizations()->sole();

    expect($cultivar->name)->toBe('Spring Glow')
        ->and($cultivar->colors->modelKeys())->toBe([$pink->id])
        ->and($cultivar->image_paths)->toHaveCount(1);
    $path = $cultivar->image_paths[0];
    expect($path)->toStartWith('uploads/images/cultivars/');
    $disk->assertExists($path);

    expect($cultivar->properties->plant_type)->toBe(PlantType::SHRUB->value)
        ->and($cultivar->properties->growthStyles()->sole()->name)->toBe(GrowthPattern::SHRUB->value)
        ->and($cultivar->properties->gardenStyles->modelKeys())->toBe([$gardenStyle->id])
        ->and($cultivar->properties->traits()->sole()->trait_index)->toBe(PlantTrait::HAS_SCENT);

    expect($cultivar->foliage->retention)->toBe(LeafRetention::DECIDUOUS->value)
        ->and((bool) $cultivar->foliage->seasonal_color_change)->toBeTrue()
        ->and($cultivar->foliage->defaultColors->modelKeys())->toBe([$green->id])
        ->and($cultivar->foliage->springColors->modelKeys())->toBe([$bronze->id])
        ->and($cultivar->foliage->summerColors->modelKeys())->toBe([$pink->id])
        ->and($cultivar->foliage->fallColors->modelKeys())->toBe([$orange->id])
        ->and($cultivar->foliage->winterColors->modelKeys())->toBe([$silver->id]);

    expect($cultivar->environment->winter_hardiness)->toBe(HardinessZone::ZONE_6)
        ->and($cultivar->environment->ph_range)->toBe([5.5, 7.5])
        ->and($cultivar->environment->ground_nutrition_minimum)->toBe(GroundNutrition::DECENT)
        ->and($cultivar->environment->soil_moisture)->toBe(Moisture::DAMP)
        ->and($cultivar->environment->soilTypes->modelKeys())->toBe([$soil->id])
        ->and($cultivar->environment->sunExposures()->sole()->value)->toBe(SunExposure::SUN->value);

    expect($cultivar->blooming->months()->orderBy('index')->pluck('index')->all())->toBe([4, 5])
        ->and($cultivar->blooming->colors->modelKeys())->toBe([$pink->id]);

    expect($maintenance->group)->toBe(GrowthPattern::DEFAULT)
        ->and($maintenance->watering_needs)->toBe(IntensityLevel::LOW)
        ->and($maintenance->maintenance_rich)->toBeTrue()
        ->and($maintenance->difficulty)->toBe(MaintenanceDifficulty::BEGINNER)
        ->and($maintenance->shortening)->toBe($shortening)
        ->and($maintenance->recommendations()->orderBy('position')->pluck('value', 'position')->all())
        ->toBe(array_combine(range(1, 12), $recommendations));

    expect($translation->language_id)->toBe($english->id)
        ->and($translation->field)->toBe('name')
        ->and($translation->value)->toBe('Spring Glow azalea')
        ->and($translation->synonyms)->toBe('Early Glow');

    $maintenanceKey = 'record-'.$maintenance->id;
    $updatedRecommendations = [...array_fill(0, 11, 0), 2];

    livewire(EditCultivar::class, ['record' => $cultivar->id])
        ->assertSchemaStateSet([
            'plant_id' => (string) $plant->id,
            'name' => 'Spring Glow',
            'colors' => [$pink->id],
            'foliage.winter_colors' => [$silver->id],
            'environment.ph_range' => [5.5, 7.5],
            "maintenance.{$maintenanceKey}.difficulty" => MaintenanceDifficulty::BEGINNER->value,
            "maintenance.{$maintenanceKey}.shortening" => $shortening,
            "maintenance.{$maintenanceKey}.recommendations" => $recommendations,
            "localizations.record-{$translation->id}.synonyms" => 'Early Glow',
        ])
        ->fillForm([
            'name' => 'Spring Glow Improved',
            'foliage.spring_colors' => [],
            'environment.sun_exposures' => [SunExposure::HALF_SHADE->value],
            'blooming.months' => [Month::JUNE->value],
            "maintenance.{$maintenanceKey}.difficulty" => MaintenanceDifficulty::INTERMEDIATE->value,
            "maintenance.{$maintenanceKey}.recommendations" => $updatedRecommendations,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $cultivar->refresh();

    expect($cultivar->name)->toBe('Spring Glow Improved')
        ->and($cultivar->image_paths)->toBe([$path])
        ->and($cultivar->foliage->defaultColors->modelKeys())->toBe([$green->id])
        ->and($cultivar->foliage->springColors)->toBeEmpty()
        ->and($cultivar->foliage->summerColors->modelKeys())->toBe([$pink->id])
        ->and($cultivar->foliage->fallColors->modelKeys())->toBe([$orange->id])
        ->and($cultivar->foliage->winterColors->modelKeys())->toBe([$silver->id])
        ->and($cultivar->environment->sunExposures()->sole()->value)->toBe(SunExposure::HALF_SHADE->value)
        ->and($cultivar->blooming->months()->sole()->index)->toBe(Month::JUNE->value)
        ->and($cultivar->blooming->colors->modelKeys())->toBe([$pink->id])
        ->and($cultivar->maintenance()->sole()->id)->toBe($maintenance->id)
        ->and($maintenance->fresh()->difficulty)->toBe(MaintenanceDifficulty::INTERMEDIATE)
        ->and($maintenance->recommendations()->orderBy('position')->pluck('value', 'position')->all())
        ->toBe(array_combine(range(1, 12), $updatedRecommendations))
        ->and($cultivar->localizations()->sole()->value)->toBe('Spring Glow azalea');
    $disk->assertExists($path);
});

it('leaves the cultivar and other tabs unchanged when maintenance validation fails', function (): void {
    $plant = Plant::factory()->create();
    $cultivar = $plant->cultivars()->create(['name' => 'Original']);
    $environment = $cultivar->environment()->create([
        'winter_hardiness' => HardinessZone::ZONE_6,
        'ph_range' => [5.5, 7.5],
    ]);
    $maintenance = $cultivar->maintenance()->create(['group' => GrowthPattern::DEFAULT]);
    $maintenance->recommendations()->create(['position' => 1, 'value' => 1]);
    $matrix = 'maintenance.record-'.$maintenance->id.'.recommendations';

    livewire(EditCultivar::class, ['record' => $cultivar->id])
        ->fillForm([
            'name' => 'Unsaved name',
            'environment.winter_hardiness' => HardinessZone::ZONE_8->value,
        ])
        ->set('data.'.$matrix, [3, ...array_fill(0, 11, 0)])
        ->call('save')
        ->assertHasFormErrors([$matrix]);

    expect($cultivar->fresh()->name)->toBe('Original')
        ->and($environment->fresh()->winter_hardiness)->toBe(HardinessZone::ZONE_6)
        ->and($maintenance->recommendations()->pluck('value', 'position')->all())->toBe([1 => 1]);
});

it('accepts a cultivar payload with optional sections omitted', function (): void {
    $plant = Plant::factory()->create();

    livewire(CreateCultivar::class)
        ->fillForm([
            'plant_id' => $plant->id,
            'name' => 'Minimal cultivar',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $cultivar = $plant->cultivars()->sole();
    expect($cultivar->name)->toBe('Minimal cultivar')
        ->and($cultivar->image_paths)->toBeEmpty()
        ->and($cultivar->properties)->toBeNull()
        ->and($cultivar->foliage)->toBeNull()
        ->and($cultivar->environment)->toBeNull()
        ->and($cultivar->blooming)->toBeNull()
        ->and($cultivar->localizations)->toBeEmpty();
});

it('persists maintenance tabs only when the cultivar is saved', function (): void {
    $plant = Plant::factory()->create();
    $cultivar = $plant->cultivars()->create(['name' => 'Shrub cultivar']);
    $cultivar->properties()->create(['plant_type' => PlantType::SHRUB->value]);
    $default = $cultivar->maintenance()->create(['group' => GrowthPattern::DEFAULT]);

    $component = 'cultivars-tabs.maintenance';
    $add = TestAction::make('add')->schemaComponent($component);
    $page = livewire(EditCultivar::class, ['record' => $cultivar->id])
        ->assertActionHidden($add)
        ->fillForm(['properties.growth_styles' => [GrowthPattern::SHRUB->value]])
        ->callAction($add, data: ['group' => GrowthPattern::SHRUB->value])
        ->assertHasNoActionErrors();

    expect($cultivar->maintenance()->sole()->id)->toBe($default->id);

    $page->call('save')->assertHasNoFormErrors();

    $shrub = $cultivar->maintenance()->where('group', GrowthPattern::SHRUB->value)->sole();
    $page = livewire(EditCultivar::class, ['record' => $cultivar->id])
        ->callAction(TestAction::make('delete')->schemaComponent($component), arguments: ['item' => 'record-'.$shrub->id]);

    expect($shrub->fresh())->not->toBeNull();

    $page->call('save')->assertHasNoFormErrors();

    expect($cultivar->maintenance()->sole()->id)->toBe($default->id);
});

it('rejects invalid maintenance groups before saving the cultivar or its relationships', function (array $groups): void {
    $plant = Plant::factory()->create();
    $cultivar = $plant->cultivars()->create(['name' => 'Original cultivar']);
    $properties = $cultivar->properties()->create(['plant_type' => PlantType::SHRUB]);
    $properties->growthStyles()->create(['name' => GrowthPattern::SHRUB->value]);
    $default = $cultivar->maintenance()->create(['group' => GrowthPattern::DEFAULT]);

    livewire(EditCultivar::class, ['record' => $cultivar->id])
        ->fillForm(['name' => 'Unsaved name'])
        ->set('data.maintenance', array_map(static fn (mixed $group): array => ['group' => $group], $groups))
        ->call('save')
        ->assertHasFormErrors(['maintenance']);

    expect($cultivar->fresh()->name)->toBe('Original cultivar')
        ->and($cultivar->maintenance()->sole()->id)->toBe($default->id);
})->with([
    'unknown group' => [['default', 'unknown']],
    'growth style that is not selected' => [['default', 'tree']],
    'array instead of a group' => [['default', ['shrub']]],
    'duplicate default' => [['default', 'default']],
    'duplicate selected group' => [['default', 'shrub', 'shrub']],
    'missing default' => [['shrub']],
    'empty collection' => [[]],
]);

it('adds a default tab when editing a cultivar with only a growth-specific maintenance group', function (): void {
    $plant = Plant::factory()->create();
    $cultivar = $plant->cultivars()->create(['name' => 'Older cultivar']);
    $properties = $cultivar->properties()->create(['plant_type' => PlantType::SHRUB]);
    $properties->growthStyles()->create(['name' => GrowthPattern::SHRUB->value]);
    $shrub = $cultivar->maintenance()->create(['group' => GrowthPattern::SHRUB]);

    $page = livewire(EditCultivar::class, ['record' => $cultivar->id]);

    expect(array_column($page->get('data.maintenance'), 'group'))->toBe(['shrub', 'default'])
        ->and($cultivar->maintenance()->sole()->id)->toBe($shrub->id);

    $page->call('save')->assertHasNoFormErrors();

    expect($cultivar->maintenance()->where('group', GrowthPattern::DEFAULT->value)->count())->toBe(1)
        ->and($shrub->fresh()->group)->toBe(GrowthPattern::SHRUB);
});
