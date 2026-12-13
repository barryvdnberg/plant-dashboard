<?php

use App\Filament\Pages\Auth\EditProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

it('switches preloaded profile tabs without sending a request or losing a draft', function (): void {
    actingAs(User::factory()->admin()->create(['locale' => 'en']));

    $name = 'input[autocomplete="name"]';
    $preferences = '[role="tab"]:has-text("Display preferences")';
    $account = '[role="tab"]:has-text("Account")';
    $page = visit(EditProfile::getUrl(panel: 'admin'))
        ->assertVisible($name)
        ->assertPresent('#display-preferences-form')
        ->assertMissing('#display-preferences-form');

    $page->script(<<<'JS'
        () => {
            const updateUri = document.querySelector('[data-update-uri]').dataset.updateUri;
            const updatePath = new URL(updateUri, location.href).pathname;
            const fetch = window.fetch;
            window.profileUpdateCount = 0;

            window.fetch = function (input, ...options) {
                const url = new URL(input instanceof Request ? input.url : input, location.href);
                if (url.pathname === updatePath) window.profileUpdateCount++;

                return fetch.call(this, input, ...options);
            };
        }
        JS);

    $page->fill($name, 'Unsaved profile draft')
        ->click($preferences)
        ->assertVisible('#display-preferences-form')
        ->assertMissing('#password-form')
        ->click($account)
        ->assertVisible('#password-form')
        ->assertValue($name, 'Unsaved profile draft')
        ->click($preferences)
        ->assertVisible('#display-preferences-form');

    expect($page->script('window.profileUpdateCount'))->toBe(0)
        ->and($page->script('new URLSearchParams(location.search).get("tab")'))->toBe('preferences');

    $page->refresh()->assertVisible('#display-preferences-form')->assertNoJavaScriptErrors();
});
