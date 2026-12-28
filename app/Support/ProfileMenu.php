<?php

namespace App\Support;

use Filament\Facades\Filament;
use Filament\Navigation\MenuItem;

class ProfileMenu
{
    public static function make(): MenuItem
    {
        return MenuItem::make()
            ->label(fn (): string => Filament::getUserName(Filament::auth()->user()));
    }
}
