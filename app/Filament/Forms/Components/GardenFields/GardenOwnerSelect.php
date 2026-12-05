<?php

namespace App\Filament\Forms\Components\GardenFields;

use App\Models\User;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Auth;

final class GardenOwnerSelect
{
    public static function make(): Select
    {
        return Select::make('user_id')
            ->relationship('user', 'name')
            ->required()
            ->exists('users', 'id')
            ->default(function (): int|string|null {
                $id = Auth::id();

                if (User::find($id)) {
                    return $id;
                }

                return null;
            });
    }
}
