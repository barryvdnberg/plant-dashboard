<?php

namespace App\Filament\Forms\Components\SoilTypeFields;

use App\Filament\Forms\Components\ImageUpload;

class SoilTypeImageUpload
{
    public static function make(string $name = 'image_path'): ImageUpload
    {
        // Soil types use the existing shared garden image directory.
        return ImageUpload::make($name)
            ->directory('uploads/images/gardens');
    }
}
