<?php

namespace App\Filament\Resources\ModulResource\Pages;

use App\Filament\Resources\ModulResource;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class ListModuls extends ListRecords
{
    protected static string $resource = ModulResource::class;

    public function getTitle(): string
    {
        return Filament::getCurrentPanel()?->getId() === 'mahasiswa' ? 'Modul Praktikum' : 'Daftar Modul';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return Filament::getCurrentPanel()?->getId() === 'mahasiswa'
            ? new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Temukan materi praktikum yang dibagikan untuk kelas Anda.</span>')
            : new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Kelola dan bagikan materi praktikum kepada mahasiswa.</span>');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('New Modul'),
        ];
    }
}
