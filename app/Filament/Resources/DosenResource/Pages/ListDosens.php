<?php

namespace App\Filament\Resources\DosenResource\Pages;

use App\Filament\Resources\DosenResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class ListDosens extends ListRecords
{
    protected static string $resource = DosenResource::class;

    public function getSubheading(): string | Htmlable | null
    {
        return new HtmlString('<span class="text-xs text-gray-500 dark:text-gray-400">Kelola Data Dosen Pengampu Praktikum</span>');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Tambah Dosen Baru'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            DosenResource\Widgets\DosenStatsOverview::class,
        ];
    }

}
