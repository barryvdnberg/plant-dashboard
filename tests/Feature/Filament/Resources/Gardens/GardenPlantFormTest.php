<?php

use App\Filament\App\Resources\Gardens\Pages\EditGarden;
use App\Filament\Resources\Gardens\RelationManagers\PlantsRelationManager;
use App\Models\Cultivar;
use App\Models\Garden;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

beforeEach(function (): void {
    actingAs(User::factory()->create());
    Filament::setCurrentPanel('app');
    Filament::bootCurrentPanel();
});

it('parses and saves the complete garden plant create and edit payloads', function (): void {
    $garden = Garden::factory()->for(auth()->user())->create();
    [$originalCultivar, $newCultivar] = Cultivar::factory()->count(2)->create();
    $manager = ['ownerRecord' => $garden, 'pageClass' => EditGarden::class];

    livewire(PlantsRelationManager::class, $manager)
        ->callTableAction('create', data: [
            'cultivar_id' => (string) $originalCultivar->id,
            'name' => '  Patio plant  ',
            'size' => '12.25',
        ])
        ->assertHasNoTableActionErrors();

    $plant = $garden->plants()->sole();
    expect($plant->cultivar_id)->toBe($originalCultivar->id)
        ->and($plant->name)->toBe('Patio plant')
        ->and((float) $plant->size)->toBe(12.25);

    livewire(PlantsRelationManager::class, $manager)
        ->callTableAction('edit', $plant, data: [
            'cultivar_id' => (string) $newCultivar->id,
            'name' => '  Corner plant  ',
            'size' => '28.50',
        ])
        ->assertHasNoTableActionErrors();

    $plant->refresh();
    expect($plant->garden_id)->toBe($garden->id)
        ->and($plant->cultivar_id)->toBe($newCultivar->id)
        ->and($plant->name)->toBe('Corner plant')
        ->and((float) $plant->size)->toBe(28.5);

    livewire(PlantsRelationManager::class, $manager)
        ->callTableAction('edit', $plant, data: ['size' => ''])
        ->assertHasNoTableActionErrors();

    expect($plant->fresh()->size)->toBeNull();
});

it('rejects an invalid size without saving other garden plant changes', function (): void {
    $garden = Garden::factory()->for(auth()->user())->create();
    [$originalCultivar, $newCultivar] = Cultivar::factory()->count(2)->create();
    $plant = $garden->plants()->create([
        'cultivar_id' => $originalCultivar->id,
        'name' => 'Existing plant',
        'size' => 12.25,
    ]);

    livewire(PlantsRelationManager::class, ['ownerRecord' => $garden, 'pageClass' => EditGarden::class])
        ->callTableAction('edit', $plant, data: [
            'cultivar_id' => (string) $newCultivar->id,
            'name' => 'Pending name',
            'size' => '-1.5',
        ])
        ->assertHasTableActionErrors(['size' => 'min']);

    $plant->refresh();
    expect($plant->cultivar_id)->toBe($originalCultivar->id)
        ->and($plant->name)->toBe('Existing plant')
        ->and((float) $plant->size)->toBe(12.25);
});
