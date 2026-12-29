<?php

namespace App\Filament\Resources\ModulResource\Pages;

use App\Filament\Resources\ModulResource;
use App\Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class CreateModul extends CreateRecord
{
    protected static string $resource = ModulResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Bagikan materi praktikum kepada mahasiswa di kelas yang Anda ampu.</span>');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['nidn_dosen'] = auth('dosen')->id();
        ModulResource::validateFilePath($data);

        return ModulResource::assignSchedule($data);
    }
}
