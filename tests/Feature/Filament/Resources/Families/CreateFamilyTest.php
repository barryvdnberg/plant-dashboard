<?php

use App\Filament\Resources\Families\Pages\CreateFamily;
use App\Filament\Resources\Families\Pages\EditFamily;
use App\Models\Family;
use App\Models\Language;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Livewire\livewire;

beforeEach(function (): void {
    actingAs(User::factory()->admin()->create());
    createRequiredLanguages();

    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
});

it('creates a family', function (): void {
    $name = 'Test botanical family';

    livewire(CreateFamily::class)
        ->fillForm([
            'name' => $name,
            'image_paths' => [],
            'localizations' => [],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas(Family::class, ['name' => $name]);
});

it('keeps the family image when its translation is edited', function (): void {
    config(['filament.default_filesystem_disk' => 'public', 'livewire.temporary_file_upload.disk' => 'local']);
    Storage::fake('local');
    $disk = Storage::fake('public');
    $image = UploadedFile::fake()->createWithContent('family.png', file_get_contents(base_path('tests/Fixtures/Files/landscape.png')));
    $english = Language::whereCode('en')->sole();

    livewire(CreateFamily::class)
        ->fillForm([
            'name' => 'Rosaceae',
            'image_paths' => [$image],
            'localizations' => [[
                'language_id' => $english->id,
                'field' => 'name',
                'value' => 'Rose family',
            ]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $family = Family::whereName('Rosaceae')->sole();
    $translation = $family->localizations()->sole();
    expect($family->image_paths)->toHaveCount(1);
    $path = $family->image_paths[0];
    expect($path)->toStartWith('uploads/images/families/');
    $disk->assertExists($path);

    $translationPath = 'localizations.record-'.$translation->id.'.value';
    livewire(EditFamily::class, ['record' => $family->id])
        ->assertSchemaStateSet([$translationPath => 'Rose family'])
        ->fillForm([$translationPath => 'The rose family'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($family->fresh()->image_paths)->toBe([$path])
        ->and($translation->fresh()->value)->toBe('The rose family');
    $disk->assertExists($path);
});
