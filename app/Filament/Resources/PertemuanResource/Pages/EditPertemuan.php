<?php

namespace App\Filament\Resources\PertemuanResource\Pages;

use App\Filament\Resources\PertemuanResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPertemuan extends EditRecord
{
    protected static string $resource = PertemuanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->modalDescription('Deleting this meeting will also delete all associated student attendance records.')
                ->label('Delete Pertemuan'),
        ];
    }
}
