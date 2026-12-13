<?php

namespace App\Filament\Pages\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Facades\Filament;
use Filament\Schemas\Schema;

abstract class AdminProfileForm extends BaseEditProfile
{
    public function mount(): void
    {
        $this->authorizeAdmin();
        parent::mount();
    }

    public function save(): void
    {
        $this->authorizeAdmin();
        parent::save();
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Filament::getCurrentPanel()?->getId() === 'admin' && $this->getUser()->is_admin, 403);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->getFormContentComponent()]);
    }

    protected function getSaveFormAction(): Action
    {
        // More forms can be mounted on the profile page at one time.
        return parent::getSaveFormAction()->keyBindings([]);
    }
}
