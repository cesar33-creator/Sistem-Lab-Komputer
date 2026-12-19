<?php

namespace App\Filament\Resources\MahasiswaResource\Widgets;

use App\Models\Mahasiswa;
use Filament\Widgets\Widget;

class MahasiswaHeaderToolbar extends Widget
{
    protected static string $view = 'filament.resources.mahasiswa-resource.widgets.mahasiswa-header-toolbar';

    public function getViewData(): array
    {
        return [
            'totalMahasiswa' => Mahasiswa::count(),
        ];
    }
}
