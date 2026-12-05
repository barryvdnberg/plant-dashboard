<?php

use App\Filament\Resources\SoilTypes\Pages\CreateSoilType;
use App\Filament\Resources\SoilTypes\Pages\EditSoilType;
use App\Models\SoilType;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

it('stores a single soil type image and keeps it when the name changes', function (): void {
    actingAs(User::factory()->admin()->create());
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();

    config(['filament.default_filesystem_disk' => 'public', 'livewire.temporary_file_upload.disk' => 'local']);
    Storage::fake('local');
    $disk = Storage::fake('public');
    $image = UploadedFile::fake()->createWithContent('soil.png', file_get_contents(base_path('tests/Fixtures/Files/landscape.png')));

    livewire(CreateSoilType::class)
        ->fillForm(['name' => 'Loam', 'image_path' => [$image], 'localizations' => []])
        ->call('create')
        ->assertHasNoFormErrors();

    $soilType = SoilType::whereName('Loam')->sole();
    $path = $soilType->image_path;
    expect($path)->toStartWith('uploads/images/gardens/');
    $disk->assertExists($path);

    livewire(EditSoilType::class, ['record' => $soilType->id])
        ->fillForm(['name' => 'Sandy loam'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($soilType->fresh()->image_path)->toBe($path)
        ->and($soilType->fresh()->name)->toBe('Sandy loam');
    $disk->assertExists($path);
});
