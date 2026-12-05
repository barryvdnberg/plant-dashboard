<?php

namespace App\Filament\Forms\Components\CultivarFields;

use App\Filament\Forms\Components\ImageUpload;

final class CultivarImageUpload
{
    public static function make(string $name = 'image_paths'): ImageUpload
    {
        return ImageUpload::make($name)
            ->multiple()
            ->directory('uploads/images/cultivars');
    }
}
