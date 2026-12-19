<?php

namespace App\Filament\Resources\DosenResource\Widgets;

use App\Models\Dosen;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DosenStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total Dosen', Dosen::count())
                ->description('16 aktif • 2 cuti')
                ->descriptionIcon('heroicon-m-user-group'),
        ];
    }
}