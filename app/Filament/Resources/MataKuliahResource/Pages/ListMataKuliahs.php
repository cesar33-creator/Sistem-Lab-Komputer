<?php

namespace App\Filament\Resources\MataKuliahResource\Pages;

use App\Filament\Resources\MataKuliahResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class ListMataKuliahs extends ListRecords
{
    protected static string $resource = MataKuliahResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Mata Kuliah';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Daftar mata kuliah yang tersedia untuk kegiatan perkuliahan dan praktikum.</span>');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('New Mata Kuliah')
        ];
    }
}
