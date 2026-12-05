<?php

namespace App\Filament\Forms\Components\FamilyFields;

use App\Filament\Forms\Components\ImageUpload;

class FamilyImageUpload
{
    public static function make(string $name = 'image_paths'): ImageUpload
    {
        return ImageUpload::make($name)
            ->multiple()
            ->directory('uploads/images/families');
    }
}
