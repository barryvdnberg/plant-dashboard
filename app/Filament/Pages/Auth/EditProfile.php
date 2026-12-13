<?php

namespace App\Filament\Pages\Auth;

use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;

class EditProfile extends AdminProfileForm
{
    private const PROFILE_ATTRIBUTES = ['name', 'email'];

    public function content(Schema $schema): Schema
    {
        // Eager tabs switch in the browser, and each form keeps its own Livewire state.
        return $schema->components([
            Tabs::make(static::getLabel())
                ->key('profile-tabs')
                ->contained(false)
                ->persistTabInQueryString()
                ->tabs([
                    Tab::make(__('preferences.account'))
                        ->key('account', isInheritable: false)
                        ->schema([
                            $this->getFormContentComponent(),
                            Livewire::make(ChangePassword::class),
                            ...Arr::wrap($this->getMultiFactorAuthenticationContentComponent()),
                        ]),
                    Tab::make(__('preferences.display_preferences'))
                        ->key('preferences', isInheritable: false)
                        ->schema([Livewire::make(EditDisplayPreferences::class)]),
                ]),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(static::getLabel())->schema([
                $this->getNameFormComponent()->autocomplete('name'),
                $this->getEmailFormComponent()->autocomplete('email'),
                $this->getCurrentPasswordFormComponent(),
            ]),
        ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // The parent fills from the user model, so filter the values sent to this form.
        return Arr::only($data, self::PROFILE_ATTRIBUTES);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return Arr::only($data, self::PROFILE_ATTRIBUTES);
    }

    protected function afterSave(): void
    {
        $this->data = Arr::only($this->data ?? [], self::PROFILE_ATTRIBUTES);
    }
}
