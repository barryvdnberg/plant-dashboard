<?php

namespace App\Filament\Pages\Auth;

use App\Enums\NameDisplay;
use App\Filament\Forms\Builder\Partials\NameDisplayPreferencesForm;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;

class EditDisplayPreferences extends AdminProfileForm
{
    private const PREFERENCE_ATTRIBUTES = ['locale', 'name_display_preference', 'name_display_overrides'];

    protected string $view = 'filament.pages.auth.profile-form';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('preferences.region'))->schema([
                Select::make('locale')
                    ->label(__('preferences.locale'))
                    ->helperText(__('preferences.locale_help'))
                    ->placeholder(__('preferences.default_locale'))
                    ->options(config('localization.locales'))
                    ->in(array_keys(config('localization.locales'))),
            ]),
            NameDisplayPreferencesForm::make(),
        ]);
    }

    public function getFormContentComponent(): Component
    {
        return parent::getFormContentComponent()->id('display-preferences-form');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = Arr::only($data, self::PREFERENCE_ATTRIBUTES);
        $data['name_display_preference'] ??= NameDisplay::Scientific->value;
        $data['name_display_overrides'] ??= [];

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return NameDisplayPreferencesForm::normalize(Arr::only($data, self::PREFERENCE_ATTRIBUTES));
    }

    protected function getRedirectUrl(): string
    {
        // Refresh the whole panel so the saved language applies outside the preferences form.
        return EditProfile::getUrl(['tab' => 'preferences'], panel: 'admin');
    }
}
