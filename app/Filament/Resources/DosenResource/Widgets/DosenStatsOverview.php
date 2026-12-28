<?php

namespace App\Filament\Resources\DosenResource\Widgets;

use App\Models\Dosen;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DosenStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $programCount = Dosen::query()->distinct()->count('id_prodi');

        return [
            Stat::make('Total Dosen', Dosen::count())
                ->description("Terdaftar di {$programCount} program studi")
                ->descriptionIcon('heroicon-m-user-group'),
        ];
    }
}
