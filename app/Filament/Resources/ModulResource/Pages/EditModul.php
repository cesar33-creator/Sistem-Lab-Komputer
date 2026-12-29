<?php

namespace App\Filament\Resources\ModulResource\Pages;

use App\Filament\Resources\ModulResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\HtmlString;
use Illuminate\Contracts\Support\Htmlable;

class EditModul extends EditRecord
{
    protected static string $resource = ModulResource::class;

    public function getTitle(): string
    {
        return 'Edit Modul';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Perbarui informasi dan materi modul untuk kelas tujuan.</span>');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['kelas_mata_kuliah'] = $this->record->id_matkul
            ? "{$this->record->id_kelas}:{$this->record->id_matkul}"
            : 'legacy';

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        ModulResource::validateFilePath($data);

        return ModulResource::assignSchedule($data, $this->record);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label('Delete Modul'),
        ];
    }
}
