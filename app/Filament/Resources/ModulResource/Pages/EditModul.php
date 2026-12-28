<?php

namespace App\Filament\Resources\ModulResource\Pages;

use App\Filament\Resources\ModulResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditModul extends EditRecord
{
    protected static string $resource = ModulResource::class;

    public function getTitle(): string
    {
        return 'Edit Modul';
    }

    public function getSubheading(): ?string
    {
        return 'Perbarui informasi dan materi modul untuk kelas tujuan.';
    }

    protected function getSaveFormAction(): Actions\Action
    {
        return parent::getSaveFormAction()->label('Simpan Perubahan');
    }

    protected function getCancelFormAction(): Actions\Action
    {
        return parent::getCancelFormAction()->label('Batal');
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
            Actions\DeleteAction::make(),
        ];
    }
}
