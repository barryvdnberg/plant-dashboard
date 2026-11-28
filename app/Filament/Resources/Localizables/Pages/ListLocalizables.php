<?php

namespace App\Filament\Resources\Localizables\Pages;

use App\Filament\Resources\Localizables\LocalizableResource;
use Filament\Resources\Pages\ListRecords;

class ListLocalizables extends ListRecords
{
    protected static string $resource = LocalizableResource::class;
}
