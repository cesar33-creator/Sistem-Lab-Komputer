<?php

namespace App\Filament\Resources\Pages;

use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord as BaseCreateRecord;

abstract class CreateRecord extends BaseCreateRecord
{
    protected function getRedirectUrl(): string
    {
        return Filament::getCurrentPanel()?->getId() === 'admin'
            ? static::getResource()::getUrl('index')
            : parent::getRedirectUrl();
    }
}
