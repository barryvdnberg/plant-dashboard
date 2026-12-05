<?php

namespace App\Filament\Forms\Components\GardenStyleFields;

use App\Filament\Forms\Components\ImageUpload;

final class GardenStyleImageUpload
{
    public static function make(string $name = 'image_paths'): ImageUpload
    {
        return ImageUpload::make($name)
            ->multiple()
            ->directory('uploads/images/gardens');
    }
}
