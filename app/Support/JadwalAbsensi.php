<?php

namespace App\Support;

use App\Models\JadwalLab;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class JadwalAbsensi
{
    public static function query(): Builder
    {
        $nidn = Auth::guard('dosen')->id();
        abort_unless(Filament::getCurrentPanel()?->getId() === 'dosen' && $nidn !== null, 403);

        return JadwalLab::query()->where('nidn_dosen', $nidn);
    }

    public static function options(): Collection
    {
        $schedules = self::query()->with(['kelas', 'mataKuliah'])->orderBy('id')->get();
        $labels = $schedules->mapWithKeys(fn (JadwalLab $jadwal) => [
            $jadwal->id => ($jadwal->kelas?->nama_kelas ?? $jadwal->nama_kelas).' - '.($jadwal->mataKuliah?->nama_matkul ?? 'Mata kuliah tidak diketahui'),
        ]);
        $duplicates = $labels->duplicates();

        return $schedules->mapWithKeys(function (JadwalLab $jadwal) use ($labels, $duplicates): array {
            $label = $labels[$jadwal->id];
            if ($duplicates->contains($label)) {
                $label .= ' ('.$jadwal->hari.' '.substr((string) $jadwal->jam_mulai, 0, 5).' - '.substr((string) $jadwal->jam_selesai, 0, 5).', jadwal '.$jadwal->id.')';
            }

            return [$jadwal->id => $label];
        });
    }

    public static function find(int $id): JadwalLab
    {
        return self::query()->findOrFail($id);
    }
}
