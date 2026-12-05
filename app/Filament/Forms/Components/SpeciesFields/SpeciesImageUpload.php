<?php

namespace App\Filament\Forms\Components\SpeciesFields;

use App\Filament\Forms\Components\ImageUpload;

class SpeciesImageUpload
{
    public static function make(string $name = 'image_paths'): ImageUpload
    {
        return ImageUpload::make($name)
            ->multiple()
            ->directory('uploads/images/species');
    }
}
