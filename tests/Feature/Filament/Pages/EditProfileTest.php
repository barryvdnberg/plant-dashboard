<?php

use App\Enums\NameDisplay;
use App\Enums\NameDisplayGroup;
use App\Filament\Pages\Auth\ChangePassword;
use App\Filament\Pages\Auth\EditDisplayPreferences;
use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Resources\Cultivars\Pages\ListCultivars;
use App\Models\Cultivar;
use App\Models\Language;
use App\Models\Plant;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\postJson;
use function Pest\Livewire\livewire;

function profileTestSnapshot(TestResponse $response, string $component): string
{
    preg_match_all('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
    $snapshot = collect($matches[1])
        ->map(fn ($snapshot) => html_entity_decode($snapshot, ENT_QUOTES))
        ->first(fn ($snapshot) => json_decode($snapshot, true)['memo']['name'] === $component);
    expect($snapshot)->toBeString();

    return $snapshot;
}

beforeEach(function (): void {
    config(['app.locale' => 'en']);
    app()->setLocale('en');
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
});

it('registers the built-in profile only in the admin panel', function (): void {
    expect(Filament::getPanel('admin')->getProfilePage())->toBe(EditProfile::class)
        ->and(Filament::getPanel('admin')->isProfilePageSimple())->toBeFalse()
        ->and(Filament::getPanel('app')->hasProfile())->toBeFalse();

    get('/admin/profile')->assertRedirect('/admin/login');
    actingAs(User::factory()->create());
    get('/admin/profile')->assertForbidden();
    actingAs(User::factory()->admin()->create());
    get('/admin/profile')->assertOk()
        ->assertSee('id="password-form"', escape: false)
        ->assertSee('id="display-preferences-form"', escape: false)
        ->assertSee('Regional settings')->assertSee('Display by group')->assertSee('Save changes');
    get('/admin/profile?tab=preferences')->assertOk()
        ->assertSee('Save changes');
});

it('saves language and name display preferences together and scopes the update to preferences', function (): void {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    actingAs($admin);

    livewire(EditDisplayPreferences::class)
        ->assertFormSet(['name_display_preference' => NameDisplay::Scientific])
        ->assertFormFieldDoesNotExist('email')
        ->fillForm([
            'locale' => 'nl',
            'name_display_preference' => 'scientific',
            'name_display_overrides' => ['cultivars' => 'translated', 'plants' => null],
        ])
        ->set('data.name', 'Unsaved name')
        ->set('data.id', $other->id)
        ->set('data.is_admin', false)
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified()
        ->assertRedirect(EditProfile::getUrl(['tab' => 'preferences'], panel: 'admin'));

    expect($admin->fresh()->locale)->toBe('nl')
        ->and($admin->fresh()->name_display_preference)->toBe(NameDisplay::Scientific)
        ->and($admin->fresh()->name_display_overrides)->toBe(['cultivars' => 'translated'])
        ->and($admin->fresh()->name)->toBe($admin->name)
        ->and($admin->fresh()->is_admin)->toBeTrue()
        ->and($other->fresh()->locale)->toBeNull();

    livewire(EditDisplayPreferences::class)->assertFormSet([
        'locale' => 'nl',
        'name_display_overrides.cultivars' => NameDisplay::Translated,
    ]);
});

it('clears overrides to inherit the global choice', function (): void {
    $admin = User::factory()->admin()->create([
        'name_display_preference' => NameDisplay::Translated,
        'name_display_overrides' => ['cultivars' => 'scientific'],
    ]);
    actingAs($admin);

    livewire(EditDisplayPreferences::class)
        ->fillForm(['name_display_overrides' => ['cultivars' => null]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($admin->fresh()->name_display_overrides)->toBeNull()
        ->and($admin->fresh()->nameDisplayFor(NameDisplayGroup::Cultivars))->toBe(NameDisplay::Translated);
});

it('rejects unsupported locales and display choices', function (array $data, array $errors): void {
    $admin = User::factory()->admin()->create();
    actingAs($admin);

    livewire(EditDisplayPreferences::class)
        ->fillForm($data)
        ->call('save')
        ->assertHasFormErrors($errors);

    expect($admin->fresh()->locale)->toBeNull()
        ->and($admin->fresh()->name_display_overrides)->toBeNull();
})->with([
    [['locale' => 'unsupported'], ['locale']],
    [['name_display_preference' => 'invalid'], ['name_display_preference']],
    [['name_display_overrides' => ['cultivars' => 'invalid']], ['name_display_overrides.cultivars']],
]);

it('saves account details and confirms the current password for email changes', function (): void {
    $admin = User::factory()->admin()->create();
    actingAs($admin);

    livewire(EditProfile::class)
        ->assertFormFieldDoesNotExist('password')
        ->fillForm(['name' => 'New display name'])
        ->call('save')
        ->assertHasNoFormErrors();

    livewire(EditProfile::class)
        ->fillForm(['email' => 'new@example.com'])
        ->call('save')
        ->assertHasFormErrors(['currentPassword' => 'required']);

    livewire(EditProfile::class)
        ->fillForm(['email' => 'new@example.com', 'currentPassword' => 'password'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($admin->fresh()->name)->toBe('New display name')
        ->and($admin->fresh()->email)->toBe('new@example.com')
        ->and($admin->fresh()->password)->toBe($admin->password);
});

it('changes the password in isolation and keeps the current session authenticated', function (): void {
    $admin = User::factory()->admin()->create([
        'password' => ' old local password ',
        'name_display_preference' => NameDisplay::Translated,
        'name_display_overrides' => ['cultivars' => 'scientific'],
    ]);
    actingAs($admin);
    $newPassword = ' new local password ';

    $initial = get('/admin/profile')
        ->assertOk()
        ->assertSessionHas('password_hash_'.Filament::getAuthGuard())
        ->assertSee('autocomplete="current-password"', escape: false)
        ->assertSee('autocomplete="new-password"', escape: false)
        ->assertSee('Display by group');

    $snapshot = profileTestSnapshot($initial, ChangePassword::class);
    expect(json_decode($snapshot, true)['data']['data'][0])->toBe([
        'currentPassword' => null,
        'password' => null,
        'passwordConfirmation' => null,
    ]);

    // Livewire's component test helper bypasses the session middleware on updates.
    $updated = postJson(route('default-livewire.update'), [
        'components' => [[
            'snapshot' => $snapshot,
            'updates' => [
                'data.currentPassword' => ' old local password ',
                'data.password' => $newPassword,
                'data.passwordConfirmation' => $newPassword,
                'data.locale' => 'fr',
                'data.name' => 'Unsaved name',
                'data.name_display_preference' => 'scientific',
            ],
            'calls' => [['path' => '', 'method' => 'save', 'params' => []]],
        ]],
    ], ['X-Livewire' => 'true'])->assertOk();

    expect(json_decode($updated->json('components.0.snapshot'), true)['data']['data'][0])->toBe([
        'password' => null,
        'passwordConfirmation' => null,
    ])
        ->and(Hash::check($newPassword, $admin->fresh()->password))->toBeTrue()
        ->and($admin->fresh()->name)->toBe($admin->name);

    $admin->refresh();
    expect($admin->locale)->toBeNull()
        ->and($admin->name_display_preference)->toBe(NameDisplay::Translated)
        ->and($admin->name_display_overrides)->toBe(['cultivars' => 'scientific']);

    get('/admin/profile')->assertOk();

    Filament::auth()->logout();
    livewire(Login::class)
        ->fillForm(['email' => $admin->email, 'password' => $newPassword])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect();

    expect(Filament::auth()->id())->toBe($admin->id);
});

it('requires a valid current password and matching new passwords', function (array $data, array $errors): void {
    $admin = User::factory()->admin()->create();
    actingAs($admin);

    livewire(ChangePassword::class)
        ->fillForm(array_replace([
            'currentPassword' => 'password',
            'password' => 'new local password',
            'passwordConfirmation' => 'new local password',
        ], $data))
        ->call('save')
        ->assertHasFormErrors($errors);

    expect($admin->fresh()->password)->toBe($admin->password);
})->with([
    'missing current password' => [['currentPassword' => null], ['currentPassword' => 'required']],
    'wrong current password' => [['currentPassword' => 'wrong'], ['currentPassword' => 'current_password']],
    'missing new password' => [['password' => null], ['password' => 'required']],
    'missing confirmation' => [['passwordConfirmation' => null], ['passwordConfirmation' => 'required']],
    'mismatched confirmation' => [['passwordConfirmation' => 'another password'], ['password' => 'same']],
]);

it('denies settings updates after administrator access is revoked', function (string $component, array $data): void {
    $admin = User::factory()->admin()->create();
    actingAs($admin);
    $page = livewire($component)->fillForm($data);
    $admin->forceFill(['is_admin' => false])->save();

    $page->call('save')->assertForbidden();
    expect($admin->fresh()->locale)->toBeNull()
        ->and($admin->fresh()->password)->toBe($admin->password);
})->with([
    'display preferences' => [EditDisplayPreferences::class, ['locale' => 'nl']],
    'password' => [ChangePassword::class, [
        'currentPassword' => 'password',
        'password' => 'new local password',
        'passwordConfirmation' => 'new local password',
    ]],
]);

it('applies the language on initial and subsequent Livewire admin requests only', function (): void {
    actingAs(User::factory()->admin()->create(['locale' => 'nl']));

    $response = get('/admin/profile?tab=preferences')->assertOk()->assertSee('Regionale instellingen');
    expect(app()->getLocale())->toBe('en');

    $snapshot = profileTestSnapshot($response, EditDisplayPreferences::class);

    postJson(route('default-livewire.update'), [
        'components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => []]],
    ], ['X-Livewire' => 'true'])
        ->assertOk()
        ->assertJsonPath('components.0.effects.html', fn ($html) => str_contains($html, 'Regionale instellingen'));

    expect(app()->getLocale())->toBe('en');
    get('/app/my-actions')->assertOk();
    expect(app()->getLocale())->toBe('en');
});

it('keeps the display preference active while Livewire renders table records', function (): void {
    createRequiredLanguages();
    $plant = Plant::factory()->create(['name' => 'Prunus yedoensis']);
    $cultivar = Cultivar::factory()->for($plant)->create(['name' => 'Akebono']);
    $cultivar->localizations()->create(['language_id' => Language::whereCode('nl')->value('id'), 'value' => 'Sierkers']);
    actingAs(User::factory()->admin()->create(['locale' => 'nl', 'name_display_preference' => NameDisplay::Scientific]));

    $response = get('/admin/cultivars')->assertOk()->assertSee("Prunus yedoensis 'Akebono'");
    $snapshot = profileTestSnapshot($response, ListCultivars::class);

    postJson(route('default-livewire.update'), [
        'components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => []]],
    ], ['X-Livewire' => 'true'])
        ->assertOk()
        ->assertJsonPath('components.0.effects.html', fn ($html) => str_contains($html, e("Prunus yedoensis 'Akebono'")));

    expect($cultivar->display_name)->toBe('Prunus yedoensis Akebono');
});
