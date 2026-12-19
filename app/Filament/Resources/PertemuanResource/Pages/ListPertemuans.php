<?php

namespace App\Filament\Resources\PertemuanResource\Pages;

use App\Filament\Resources\PertemuanResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class ListPertemuans extends ListRecords
{
    protected static string $resource = PertemuanResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Pertemuan';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Daftar Pertemuan Mata Kuliah.</span>');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('New Pertemuan'),
        ];
    }
}
