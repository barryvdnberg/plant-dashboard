<?php

namespace App\Filament\Forms\Components\GenusFields;

use App\Filament\Forms\Components\ImageUpload;

class GenusImageUpload
{
    public static function make(string $name = 'image_paths'): ImageUpload
    {
        return ImageUpload::make($name)
            ->multiple()
            ->directory('uploads/images/genera');
    }
}
