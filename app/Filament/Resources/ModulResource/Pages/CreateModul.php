<?php

namespace App\Filament\Resources\ModulResource\Pages;

use App\Filament\Resources\ModulResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateModul extends CreateRecord
{
    protected static string $resource = ModulResource::class;

    public function getSubheading(): ?string
    {
        return 'Bagikan materi praktikum kepada mahasiswa di kelas yang Anda ampu.';
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Simpan Modul');
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()->label('Simpan dan Tambah Lagi');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->label('Batal');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['nidn_dosen'] = auth('dosen')->id();
        ModulResource::validateFilePath($data);

        return ModulResource::assignSchedule($data);
    }
}
