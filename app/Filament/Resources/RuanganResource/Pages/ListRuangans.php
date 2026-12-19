<?php

namespace App\Filament\Resources\RuanganResource\Pages;

use App\Filament\Resources\RuanganResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class ListRuangans extends ListRecords
{
    protected static string $resource = RuanganResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Ruangan';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Daftar Ruangan Laboratorium yang tersedia.</span>');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('New Ruangan'),
        ];
    }
}
