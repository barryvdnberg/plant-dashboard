<?php

use App\Filament\Resources\Languages\Pages\CreateLanguage;
use App\Filament\Resources\Languages\Pages\EditLanguage;
use App\Models\Language;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

beforeEach(function (): void {
    actingAs(User::factory()->admin()->create());
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
});

it('creates a language and saves edits with its existing code', function (): void {
    livewire(CreateLanguage::class)
        ->fillForm(['code' => 'it', 'name' => 'Italiano', 'english_name' => 'Italian', 'localizations' => []])
        ->call('create')
        ->assertHasNoFormErrors();

    $language = Language::whereCode('it')->sole();

    livewire(EditLanguage::class, ['record' => $language->id])
        ->fillForm(['english_name' => 'Standard Italian'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($language->fresh()->code)->toBe('it')
        ->and($language->fresh()->english_name)->toBe('Standard Italian');
});

it('rejects invalid language codes before creating a record', function (?string $code): void {
    livewire(CreateLanguage::class)
        ->fillForm(['code' => $code, 'name' => 'Italiano', 'english_name' => 'Italian', 'localizations' => []])
        ->call('create')
        ->assertHasFormErrors(['code']);

    expect(Language::count())->toBe(0);
})->with([
    'missing code' => [null],
    'single letter' => ['i'],
    'uppercase code' => ['IT'],
    'numeric character' => ['i1'],
    'regional tag' => ['it-IT'],
]);

it('rejects duplicate codes on create and edit', function (): void {
    $english = Language::factory()->create(['code' => 'en']);
    $dutch = Language::factory()->create(['code' => 'nl']);

    livewire(CreateLanguage::class)
        ->fillForm(['code' => 'en', 'name' => 'English', 'english_name' => 'English', 'localizations' => []])
        ->call('create')
        ->assertHasFormErrors(['code' => 'unique']);

    livewire(EditLanguage::class, ['record' => $dutch->id])
        ->fillForm(['code' => 'en'])
        ->call('save')
        ->assertHasFormErrors(['code' => 'unique']);

    expect(Language::count())->toBe(2)
        ->and($english->fresh()->code)->toBe('en')
        ->and($dutch->fresh()->code)->toBe('nl');
});
