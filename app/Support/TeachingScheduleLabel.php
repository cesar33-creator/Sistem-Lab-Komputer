<?php

namespace App\Support;

use App\Models\JadwalLab;
use App\Models\Kelas;
use Illuminate\Support\Collection;

class TeachingScheduleLabel
{
    public static function for(JadwalLab $schedule): string
    {
        return self::forMany(collect([$schedule]));
    }

    /**
     * @param  Collection<int, JadwalLab>  $schedules
     */
    public static function forMany(Collection $schedules): string
    {
        return self::forClass($schedules->first()?->kelas, $schedules);
    }

    /**
     * @param  Collection<int, JadwalLab>  $schedules
     */
    public static function forClass(?Kelas $kelas, Collection $schedules): string
    {
        $clean = fn (?string $value): ?string => in_array(trim((string) $value), ['', '-'], true) ? null : trim($value);
        $className = $clean($kelas?->nama_kelas);
        $programName = $clean($kelas?->programStudi?->nama_prodi);

        $scheduleNames = $schedules
            ->map(fn (JadwalLab $schedule): ?string => $clean($schedule->nama_kelas))
            ->filter(fn (?string $name): bool => $name !== null && ($className === null || mb_strtolower($name) !== mb_strtolower($className)))
            ->unique(fn (string $name): string => mb_strtolower($name))
            ->sort()
            ->values()
            ->implode(', ');

        return implode(' · ', array_filter([$className, $programName, $scheduleNames], fn (?string $part): bool => $part !== null && $part !== ''))
            ?: 'Kelas tidak diketahui';
    }
}
