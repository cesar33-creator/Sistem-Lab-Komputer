<?php

namespace App\Filament;

use App\Models\JadwalLab;
use App\Models\Mahasiswa;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class DosenDashboard extends BaseDashboard
{
    protected static string $view = 'filament.dosen.pages.dashboard';

    protected static ?string $title = 'Dashboard';

    protected static ?string $slug = 'dashboard';

    public bool $showAllLowAttendance = false;

    public function toggleLowAttendance(): void
    {
        $this->showAllLowAttendance = ! $this->showAllLowAttendance;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Ringkasan kelas, kehadiran, dan jadwal mengajar</span>');
    }

    public function getDashboardDataProperty(): array
    {
        $dosen = Auth::guard('dosen')->user();
        abort_unless(Filament::getCurrentPanel()?->getId() === 'dosen' && $dosen, 403);

        $schedules = JadwalLab::query()
            ->where('nidn_dosen', $dosen->getAuthIdentifier())
            ->with(['kelas.programStudi', 'mataKuliah', 'ruangan'])
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get();
        $day = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][now()->dayOfWeek];
        $today = $schedules->filter(fn (JadwalLab $schedule): bool => mb_strtolower($schedule->hari) === mb_strtolower($day))->values();
        $time = now()->format('H:i:s');
        $next = $today->first(fn (JadwalLab $schedule): bool => $schedule->jam_mulai > $time);

        $lowAttendance = $this->lowAttendance((string) $dosen->getAuthIdentifier());

        return [
            'dosen' => $dosen->load('programStudi'),
            'classCount' => $schedules->unique(fn (JadwalLab $schedule): string => "{$schedule->id_kelas}:{$schedule->id_matkul}")->count(),
            'studentCount' => Mahasiswa::query()
                ->whereIn('id_kelas', $schedules->pluck('id_kelas')->filter()->unique())
                ->count(),
            'today' => $today,
            'next' => $next,
            'time' => $time,
            'lowAttendance' => $lowAttendance,
            'lowStudentCount' => $lowAttendance->unique('nim')->count(),
        ];
    }

    private function lowAttendance(string $nidn): Collection
    {
        return DB::table('absensis')
            ->join('pertemuans', 'pertemuans.id', '=', 'absensis.id_pertemuan')
            ->join('jadwal_labs', 'jadwal_labs.id', '=', 'pertemuans.id_jadwal')
            ->join('mahasiswas', function ($join): void {
                $join->on('mahasiswas.nim', '=', 'absensis.nim')
                    ->on('mahasiswas.id_kelas', '=', 'jadwal_labs.id_kelas');
            })
            ->join('mata_kuliahs', 'mata_kuliahs.id', '=', 'jadwal_labs.id_matkul')
            ->where('jadwal_labs.nidn_dosen', $nidn)
            ->select('mahasiswas.nim', 'mahasiswas.nama_lengkap', 'mata_kuliahs.nama_matkul', 'jadwal_labs.id as jadwal_id')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN absensis.status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) as hadir")
            ->groupBy('mahasiswas.nim', 'mahasiswas.nama_lengkap', 'mata_kuliahs.nama_matkul', 'jadwal_labs.id')
            ->havingRaw("SUM(CASE WHEN absensis.status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) * 4 < COUNT(*) * 3")
            ->orderByRaw("SUM(CASE WHEN absensis.status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) * 1.0 / COUNT(*)")
            ->orderBy('mahasiswas.nama_lengkap')
            ->get();
    }
}
