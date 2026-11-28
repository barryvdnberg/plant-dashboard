<?php

namespace App\Filament\Resources\Localizables\Pages;

use App\Filament\Resources\Localizables\LocalizableResource;
use Filament\Resources\Pages\EditRecord;

class EditLocalizable extends EditRecord
{
    protected static string $resource = LocalizableResource::class;
}
