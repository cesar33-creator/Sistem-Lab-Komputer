<?php

namespace App\Filament\Resources\AbsensiResource\Pages;

use App\Filament\Resources\AbsensiResource;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Pertemuan;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;

class ListAbsensis extends Page
{
    protected static string $resource = AbsensiResource::class;

    protected static string $view = 'filament.resources.absensi-resource.pages.absensis';

    protected static ?string $title = 'Absensi';

    public ?int $kelasId = null;

    public ?int $pertemuan = null;

    /** @var array<string, string> nim => status pilihan ('Hadir'|'Izin'|'Sakit'|'Alpha') */
    public array $status = [];

    /** @var array<string, float|int> nim => nilai progres (10 atau 0) */
    public array $progres = [];

    public function isMahasiswaPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'mahasiswa';
    }

    public function mount(): void
    {
        if ($this->isMahasiswaPanel()) {
            static::$view = 'filament.resources.absensi-resource.pages.absensi-mahasiswa';

            return;
        }

        static::$view = 'filament.resources.absensi-resource.pages.absensis';
        $this->kelasId = Kelas::query()->value('id');
        $this->pertemuan = Pertemuan::query()->value('id') ?? 1;
        $this->muatData();
    }

    public function getTitle(): string|Htmlable
    {
        return $this->isMahasiswaPanel() ? 'Absensi Praktikum' : 'Absensi';
    }

    public function getSubheading(): string|Htmlable|null
    {
        if ($this->isMahasiswaPanel()) {
            return new HtmlString('<span class="text-xs text-gray-500 dark:text-gray-400">Semester Ganjil 2026/2027 · Batas Minimal Kehadiran 75%</span>');
        }

        return new HtmlString('<span class="text-xs text-gray-500 dark:text-gray-400">Absensi Kehadiran Mahasiswa Pada Setiap Pertemuan Praktikum</span>');
    }

    public function getRekapMahasiswaProperty(): array
    {
        $mahasiswa = Auth::guard('mahasiswa')->user() ?? Filament::auth()->user();
        $nim = $mahasiswa?->nim;

        $records = $nim
            ? Absensi::query()->where('nim', $nim)->get()
            : collect();

        $normalizeStatus = static function ($record): string {
            $raw = strtolower(trim((string) ($record->status_kehadiran ?? $record->status ?? '')));

            return match ($raw) {
                'hadir' => 'hadir',
                'izin' => 'izin',
                'sakit' => 'sakit',
                'alpha', 'alfa' => 'alfa',
                default => ((float) ($record->progres ?? 0) >= 10) ? 'hadir' : 'alfa',
            };
        };

        $hadirCount = $records->filter(fn ($r) => $normalizeStatus($r) === 'hadir')->count();
        $izinCount  = $records->filter(fn ($r) => $normalizeStatus($r) === 'izin')->count();
        $sakitCount = $records->filter(fn ($r) => $normalizeStatus($r) === 'sakit')->count();
        $alfaCount  = $records->filter(fn ($r) => $normalizeStatus($r) === 'alfa')->count();

        $totalPertemuan = max($records->count(), $hadirCount + $izinCount + $sakitCount + $alfaCount);

        // Total progres mahasiswa dari tabel absensis (misal 10.00 -> 10)
        $totalProgresMahasiswa = (int) round(min(100, max(0, $records->sum(function ($r) {
            return isset($r->progres) && $r->progres !== null && $r->progres !== ''
                ? (float) $r->progres
                : 0.0;
        }))));

        // Ambil langsung daftar nama_matkul dari tabel mata_kuliahs tanpa relasi ke absensis
        $matkulList = collect();
        if (Schema::hasTable('mata_kuliahs') && Schema::hasColumn('mata_kuliahs', 'nama_matkul')) {
            $matkulList = MataKuliah::query()
                ->when(Schema::hasColumn('mata_kuliahs', 'id'), fn ($q) => $q->orderBy('id'))
                ->pluck('nama_matkul')
                ->filter(fn ($val) => filled($val))
                ->values();
        }

        $rekapMataKuliah = collect();

        if ($matkulList->isNotEmpty()) {
            $rekapMataKuliah = $matkulList->map(function ($namaMatkul, $index) use (
                $records,
                $normalizeStatus,
                $totalProgresMahasiswa,
                $matkulList
            ) {
                $isPrimaryRow = $matkulList->count() === 1 || $index === 0;

                $hadir = $isPrimaryRow
                    ? $records->filter(fn ($r) => $normalizeStatus($r) === 'hadir')->count()
                    : 0;
                $izin = $isPrimaryRow
                    ? $records->filter(fn ($r) => $normalizeStatus($r) === 'izin')->count()
                    : 0;
                $alfa = $isPrimaryRow
                    ? $records->filter(fn ($r) => $normalizeStatus($r) === 'alfa')->count()
                    : 0;
                $sakit = $isPrimaryRow
                    ? $records->filter(fn ($r) => $normalizeStatus($r) === 'sakit')->count()
                    : 0;

                $progress = $isPrimaryRow ? $totalProgresMahasiswa : 0;

                return [
                    'mata_kuliah' => (string) $namaMatkul,
                    'hadir'       => $hadir,
                    'izin'        => $izin,
                    'alfa'        => $alfa,
                    'sakit'       => $sakit,
                    'progress'    => $progress,
                ];
            })->values();
        } elseif ($records->isNotEmpty()) {
            $rekapMataKuliah = collect([[
                'mata_kuliah' => 'Praktikum',
                'hadir'       => $hadirCount,
                'izin'        => $izinCount,
                'alfa'        => $alfaCount,
                'sakit'       => $sakitCount,
                'progress'    => $totalProgresMahasiswa,
            ]]);
        }

        return [
            'mahasiswa'       => $mahasiswa,
            'hadirCount'      => $hadirCount,
            'izinCount'       => $izinCount,
            'alfaCount'       => $alfaCount,
            'sakitCount'      => $sakitCount,
            'totalPertemuan'  => $totalPertemuan,
            'rekapMataKuliah' => $rekapMataKuliah,
        ];
    }

    public function updatedKelasId(): void
    {
        if ($this->isMahasiswaPanel()) {
            return;
        }

        $this->muatData();
    }

    public function updatedPertemuan(): void
    {
        if ($this->isMahasiswaPanel()) {
            return;
        }

        $this->muatData();
    }

    protected function muatData(): void
    {
        $nims = $this->mahasiswaList->pluck('nim')->all();

        if (empty($nims) || ! $this->pertemuan) {
            $this->status = [];
            $this->progres = [];
            return;
        }

        $records = Absensi::query()
            ->whereIn('nim', $nims)
            ->where('id_pertemuan', $this->pertemuan)
            ->get(['nim', 'status_kehadiran', 'progres']);

        $byNim = $records->keyBy('nim');

        $this->status = [];
        $this->progres = [];

        foreach ($nims as $nim) {
            $row = $byNim->get($nim);
            $dbStatus = (string) ($row->status_kehadiran ?? '');
            $nilaiProgres = isset($row->progres) ? (float) $row->progres : 0.0;

            if (in_array($dbStatus, ['Hadir', 'Izin', 'Sakit', 'Alpha'], true)) {
                $this->status[$nim] = $dbStatus;
                $this->progres[$nim] = $dbStatus === 'Hadir' ? 10 : 0;
            } else {
                $this->progres[$nim] = $nilaiProgres >= 10 ? 10 : 0;
                $this->status[$nim] = $this->progres[$nim] >= 10 ? 'Hadir' : 'Alpha';
            }
        }
    }

    public function getKelasListProperty(): Collection
    {
        return Kelas::orderBy('nama_kelas')->pluck('nama_kelas', 'id');
    }

    public function getPertemuanListProperty(): Collection
    {
        $items = Pertemuan::query()->orderBy('id')->get();

        if ($items->isEmpty()) {
            return collect(range(1, 16))->mapWithKeys(fn ($i) => [$i => "Pertemuan {$i}"]);
        }

        return $items->mapWithKeys(function ($p) {
            $label = $p->judul
                ?? $p->nama_pertemuan
                ?? (isset($p->pertemuan_ke) ? "Pertemuan {$p->pertemuan_ke}" : "Pertemuan {$p->id}");

            return [$p->id => $label];
        });
    }

    public function getMahasiswaListProperty(): Collection
    {
        if (! $this->kelasId) {
            return collect();
        }

        $query = Mahasiswa::query();

        if (Schema::hasColumn('mahasiswas', 'id_kelas')) {
            $query->where('id_kelas', $this->kelasId);
        } elseif (Schema::hasColumn('mahasiswas', 'kelas_id')) {
            $query->where('kelas_id', $this->kelasId);
        }

        return $query->orderBy('nim')->get();
    }

    public function getRekapProperty(): array
    {
        $hitung = array_count_values(array_filter($this->status));

        return [
            'Hadir' => $hitung['Hadir'] ?? 0,
            'Izin'  => $hitung['Izin'] ?? 0,
            'Sakit' => $hitung['Sakit'] ?? 0,
            'Alpha' => $hitung['Alpha'] ?? 0,
        ];
    }

    public function setStatus(string $nim, string $status): void
    {
        if ($this->isMahasiswaPanel()) {
            return;
        }

        $this->status[$nim] = $status;
        $this->progres[$nim] = $status === 'Hadir' ? 10 : 0;
    }

    public function semuaHadir(): void
    {
        if ($this->isMahasiswaPanel()) {
            return;
        }

        foreach ($this->mahasiswaList as $mhs) {
            $this->status[$mhs->nim] = 'Hadir';
            $this->progres[$mhs->nim] = 10;
        }
    }

    public function rekap()
    {
        return redirect()->to(
            AbsensiResource::getUrl('rekap', [
                'kelasId'   => $this->kelasId,
                'pertemuan' => $this->pertemuan,
            ])
        );
    }

    public function simpan(): void
    {
        if ($this->isMahasiswaPanel()) {
            return;
        }

        if (! $this->pertemuan) {
            Notification::make()
                ->title('Pilih pertemuan terlebih dahulu')
                ->warning()
                ->send();

            return;
        }

        foreach ($this->mahasiswaList as $mhs) {
            $status = $this->status[$mhs->nim] ?? 'Alpha';
            $nilaiProgres = $status === 'Hadir' ? 10 : 0;
            $this->progres[$mhs->nim] = $nilaiProgres;

            Absensi::updateOrCreate(
                [
                    'nim'          => $mhs->nim,
                    'id_pertemuan' => $this->pertemuan,
                ],
                [
                    'status_kehadiran' => $status,
                    'progres'          => $nilaiProgres,
                ],
            );
        }

        Notification::make()
            ->title('Absensi berhasil disimpan')
            ->success()
            ->send();
    }
}