<?php

namespace App\Filament;

use App\Models\Absensi;
use App\Models\JadwalLab;
use App\Models\Modul;
use App\Models\Tugas;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class MahasiswaDashboard extends BaseDashboard
{
    protected static string $view = 'filament.mahasiswa.dashboard';

    protected static ?string $title = 'Dashboard';

    protected static ?string $slug = 'dashboard';

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Ringkasan kehadiran, jadwal, dan pengumuman praktikum kamu</span>');
    }

    public function getDashboardDataProperty(): array
    {
        $student = Auth::guard('mahasiswa')->user();
        abort_unless(Filament::getCurrentPanel()?->getId() === 'mahasiswa' && $student, 403);

        $nim = (string) $student->getAuthIdentifier();
        $kelasId = $student->id_kelas;
        $attendance = Absensi::query()->where('nim', $nim)
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN LOWER(status_kehadiran) = 'hadir' THEN 1 ELSE 0 END) as hadir")
            ->first();
        $total = (int) $attendance->total;
        $present = (int) $attendance->hadir;

        $day = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][now()->dayOfWeek];
        $schedules = $kelasId
            ? JadwalLab::query()->where('id_kelas', $kelasId)->with(['mataKuliah', 'ruangan'])->orderBy('jam_mulai')->orderBy('id')->get()
            : collect();
        $today = $schedules->filter(fn (JadwalLab $schedule): bool => mb_strtolower($schedule->hari) === mb_strtolower($day))->values();
        $time = now()->format('H:i:s');
        $next = $today->first(fn (JadwalLab $schedule): bool => $schedule->jam_mulai > $time);

        $pending = Tugas::query()
            ->where(function (Builder $query) use ($kelasId): void {
                if ($kelasId) {
                    $query->where('id_kelas', $kelasId)->orWhereNull('id_kelas');
                } else {
                    $query->whereNull('id_kelas');
                }
            })
            ->whereDoesntHave('pengumpulanTugas', fn (Builder $query) => $query->where('nim', $nim));
        $pendingCount = (clone $pending)->count();
        $nextDeadline = (clone $pending)->where('deadline', '>=', now())->orderBy('deadline')->value('deadline');

        $announcements = $kelasId
            ? Modul::query()->where('id_kelas', $kelasId)->whereNotNull('nidn_dosen')
                ->whereNotNull('isi_pengumuman')->whereRaw("TRIM(isi_pengumuman) <> ''")
                ->orderByDesc('tanggal')->orderByDesc('id')->limit(3)->get()
            : collect();

        return [
            'student' => $student->load('programStudi'),
            'attendanceTotal' => $total,
            'attendancePresent' => $present,
            'attendancePercent' => $total > 0 ? (int) round($present * 100 / $total) : null,
            'today' => $today,
            'next' => $next,
            'time' => $time,
            'pendingCount' => $pendingCount,
            'nextDeadline' => $nextDeadline,
            'announcements' => $announcements,
        ];
    }
}
