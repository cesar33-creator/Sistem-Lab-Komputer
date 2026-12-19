<?php

namespace App\Filament\Resources\JadwalLabResource\Pages;

use App\Filament\Resources\JadwalLabResource;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class ListJadwalLabs extends ListRecords
{
    protected static string $resource = JadwalLabResource::class;

    public function getTitle(): string|Htmlable
    {
        return Filament::getCurrentPanel()?->getId() === 'mahasiswa'
            ? 'Jadwal Praktikum'
            : 'Jadwal Lab';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'admin' => new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Jadwal penggunaan laboratorium komputer semester ganjil 2026/2027</span>'),
            'mahasiswa' => new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Semester Ganjil 2026/2027</span>'),
            'dosen' => new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Jadwal mengajar praktikum semester ganjil 2026/2027</span>'),
            default => null,
        };
    }

    protected function getHeaderActions(): array
    {
        if (Filament::getCurrentPanel()?->getId() !== 'admin') {
            return [];
        }

        return [
            Actions\CreateAction::make()
                ->label('New Jadwal Lab')
        ];
    }
}
