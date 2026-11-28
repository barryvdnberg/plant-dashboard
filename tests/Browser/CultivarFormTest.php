<?php

use App\Enums\LeafRetention;
use App\Filament\Resources\Cultivars\CultivarResource;
use App\Models\Cultivar;
use App\Models\Language;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

it('keeps unsaved cultivar edits across deferred tabs and reloads them after saving', function (): void {
    createRequiredLanguages();
    actingAs(User::factory()->admin()->create(['locale' => 'en']));

    $cultivar = Cultivar::factory()->create();
    $foliage = $cultivar->foliage()->create([
        'retention' => LeafRetention::DECIDUOUS->value,
        'seasonal_color_change' => false,
    ]);
    $translation = $cultivar->localizations()->create([
        'language_id' => Language::whereCode('en')->sole()->id,
        'field' => 'name',
        'value' => 'Original cultivar translation',
    ]);

    $tabs = '[id="form.cultivars-tabs"]';
    $foliageTab = $tabs.' [role="tab"]:has-text("Foliage")';
    $translationsTab = $tabs.' [role="tab"]:has-text("Localizations")';
    $seasonalColors = 'input[wire\:model="data.foliage.seasonal_color_change"]';
    $translationInput = 'input[wire\:model="data.localizations.record-'.$translation->id.'.value"]';
    $newTranslation = 'Updated cultivar translation';
    $savedNotification = __('filament-panels::resources/pages/edit-record.notifications.saved.title', locale: 'en');

    $page = visit(CultivarResource::getUrl('edit', ['record' => $cultivar], panel: 'admin'));
    $page->assertPresent($tabs);
    $page->script("document.getElementById('form.cultivars-tabs').scrollIntoView({ block: 'center' })");

    $page->click($foliageTab)
        ->assertVisible($seasonalColors)
        ->assertNotChecked($seasonalColors)
        ->check($seasonalColors)
        ->click($translationsTab)
        ->assertVisible($translationInput)
        ->assertValue($translationInput, $translation->value)
        ->fill($translationInput, $newTranslation)
        ->click($foliageTab)
        ->assertChecked($seasonalColors)
        ->click($translationsTab)
        ->assertValue($translationInput, $newTranslation);

    expect((bool) $foliage->fresh()->seasonal_color_change)->toBeFalse()
        ->and($translation->fresh()->value)->toBe('Original cultivar translation');

    $page->click('form[id="form"] button[type="submit"]')
        ->assertSee($savedNotification)
        ->refresh()
        ->click($translationsTab)
        ->assertVisible($translationInput)
        ->assertValue($translationInput, $newTranslation)
        ->click($foliageTab)
        ->assertChecked($seasonalColors)
        ->assertNoJavaScriptErrors();

    expect((bool) $foliage->fresh()->seasonal_color_change)->toBeTrue()
        ->and($translation->fresh()->value)->toBe($newTranslation);
});
