<?php

use App\Enums\GrowthPattern;
use App\Enums\Month;
use App\Filament\Resources\Cultivars\CultivarResource;
use App\Filament\Resources\Plants\PlantResource;
use App\Models\Plant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

it('generates a maintenance payload from blooming months before the form is saved', function (bool $nested, array $months, array $expected): void {
    createRequiredLanguages();
    actingAs(User::factory()->admin()->create(['locale' => 'en']));

    $plant = Plant::factory()->create();
    $cultivar = $plant->allCultivars()->create([
        'name' => $nested ? null : 'Winter cultivar',
    ]);
    $maintenance = $cultivar->maintenance()->create(['group' => GrowthPattern::DEFAULT]);
    $cultivar->blooming()->create()->months()->createMany(
        array_map(static fn (Month $month): array => ['index' => $month->value], $months),
    );

    $resource = $nested ? PlantResource::class : CultivarResource::class;
    $record = $nested ? $plant : $cultivar;
    $prefix = $nested ? 'baseCultivar.' : '';
    $tabsId = "form.{$prefix}cultivars-tabs";
    $tabs = '[id="'.$tabsId.'"]';
    $generate = $tabs.' :is(button, a):has-text("Generate")';
    $matrixPath = "data.{$prefix}maintenance.record-{$maintenance->id}.recommendations";
    $expectedJson = json_encode($expected, JSON_THROW_ON_ERROR);
    $savedNotification = __('filament-panels::resources/pages/edit-record.notifications.saved.title', locale: 'en');

    $page = visit($resource::getUrl('edit', ['record' => $record], panel: 'admin'));
    $page->assertPresent($tabs);
    $page->script("document.getElementById('{$tabsId}').scrollIntoView({ block: 'center' })");
    $page->click($tabs.' [role="tab"]:has-text("Maintenance")')
        ->assertPresent($generate)
        ->assertAttributeMissing($generate, 'wire:click')
        ->click($generate)
        ->assertScript(<<<JS
            () => {
                const tabs = document.getElementById('{$tabsId}');
                const component = tabs.closest('[wire\\\\:id]').\$wire;
                return JSON.stringify(component.\$get('{$matrixPath}')) === '{$expectedJson}';
            }
            JS);

    expect($maintenance->recommendations()->count())->toBe(0);

    $page->click('form[id="form"] button[type="submit"]')
        ->assertSee($savedNotification)
        ->assertNoJavaScriptErrors();

    expect($maintenance->recommendations()->orderBy('position')->pluck('value')->all())->toBe($expected);
})->with([
    'standalone cultivar' => [false, [Month::NOVEMBER, Month::DECEMBER], [1, ...array_fill(0, 8, 0), 1, 2, 2]],
    'base cultivar on a plant' => [true, [Month::JANUARY, Month::FEBRUARY], [2, 2, 1, ...array_fill(0, 8, 0), 1]],
]);
