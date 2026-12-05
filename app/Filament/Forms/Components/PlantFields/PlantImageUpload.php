<?php

namespace App\Filament\Forms\Components\PlantFields;

use App\Filament\Forms\Components\ImageUpload;

class PlantImageUpload
{
    public static function make(string $name = 'image_paths'): ImageUpload
    {
        return ImageUpload::make($name)
            ->multiple()
            ->directory('uploads/images/plants');
    }
}
