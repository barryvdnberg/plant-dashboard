<?php

namespace App\Filament\Pages\Auth;

use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;

class ChangePassword extends AdminProfileForm
{
    protected string $view = 'filament.pages.auth.profile-form';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('filament-panels::auth/pages/login.form.password.label'))->schema([
                $this->getCurrentPasswordFormComponent()
                    ->id('password-current')
                    ->visible()
                    ->belowContent(null),
                // Both fields are made visible from the start so live can also be removed.
                // Normally filament displays the confimation field only after the password is entered.
                // This is worse for auto complete with password managers, as it can only fill the first field initially.
                $this->getPasswordFormComponent()->required()->live(condition: false),
                $this->getPasswordConfirmationFormComponent()->visible(),
            ]),
        ]);
    }

    public function getFormContentComponent(): Component
    {
        return parent::getFormContentComponent()->id('password-form');
    }

    protected function getFormActions(): array
    {
        return [$this->getSaveFormAction()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [];
    }

    protected function afterSave(): void
    {
        $this->data = Arr::only($this->data ?? [], ['password']);
    }
}
