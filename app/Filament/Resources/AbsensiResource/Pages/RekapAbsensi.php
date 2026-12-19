<?php

namespace App\Filament\Resources\AbsensiResource\Pages;

use App\Filament\Resources\AbsensiResource;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\Pertemuan;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapAbsensi extends Page
{
    protected static string $resource = AbsensiResource::class;

    protected static string $view = 'filament.resources.absensi-resource.pages.rekap-absensi';

    protected static ?string $title = 'Rekap Absensi Mahasiswa';

    public ?int $kelasId = null;

    /** 'semua' atau ID pertemuan (int/string) */
    public string|int $pertemuan = 'semua';

    public function mount(): void
    {
        $this->kelasId = (int) (request()->query('kelasId') ?: Kelas::query()->value('id'));
        $this->pertemuan = 'semua';
    }

    public function isSemuaPertemuan(): bool
    {
        return (string) $this->pertemuan === 'semua';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="text-xs text-gray-500 dark:text-gray-400">Rekapitulasi Kehadiran, Progres Praktikum, dan Kelayakan Ujian Mahasiswa</span>');
    }

    public function kembaliKeAbsensi()
    {
        return redirect()->to(AbsensiResource::getUrl('index'));
    }

    public function getKelasListProperty(): Collection
    {
        return Kelas::orderBy('nama_kelas')->pluck('nama_kelas', 'id');
    }

    public function getPertemuanListProperty(): Collection
    {
        $items = Pertemuan::query()->orderBy('id')->get();

        $daftar = collect(['semua' => 'Semua']);

        if ($items->isEmpty()) {
            foreach (range(1, 16) as $i) {
                $daftar->put($i, "Pertemuan {$i}");
            }

            return $daftar;
        }

        foreach ($items as $p) {
            $label = $p->judul
                ?? $p->nama_pertemuan
                ?? (isset($p->pertemuan_ke) ? "Pertemuan {$p->pertemuan_ke}" : "Pertemuan {$p->id}");

            $daftar->put($p->id, $label);
        }

        return $daftar;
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

    public function getDataRekapProperty(): Collection
    {
        $mahasiswas = $this->mahasiswaList;

        if ($mahasiswas->isEmpty()) {
            return collect();
        }

        $nims = $mahasiswas->pluck('nim')->all();

        if (! $this->isSemuaPertemuan()) {
            $pertemuanId = (int) $this->pertemuan;

            $rows = Absensi::query()
                ->whereIn('nim', $nims)
                ->where('id_pertemuan', $pertemuanId)
                ->get(['nim', 'status_kehadiran', 'progres'])
                ->keyBy('nim');

            return $mahasiswas->map(function ($mhs) use ($rows) {
                $row = $rows->get($mhs->nim);
                $status = $row->status_kehadiran ?? '-';
                $progres = isset($row->progres) ? (float) $row->progres : 0.0;

                return [
                    'nim'          => $mhs->nim,
                    'nama_lengkap' => $mhs->nama_lengkap ?? $mhs->nama ?? '-',
                    'status'       => $status,
                    'hadir'        => $status === 'Hadir' ? 1 : 0,
                    'izin'         => $status === 'Izin' ? 1 : 0,
                    'sakit'        => $status === 'Sakit' ? 1 : 0,
                    'alpha'        => $status === 'Alpha' ? 1 : 0,
                    'progres'      => min(100, max(0, $progres)),
                    'layak_ujian'  => $progres >= 10,
                ];
            });
        }

        $allRows = Absensi::query()
            ->whereIn('nim', $nims)
            ->get(['nim', 'status_kehadiran', 'progres'])
            ->groupBy('nim');

        return $mahasiswas->map(function ($mhs) use ($allRows) {
            $records = $allRows->get($mhs->nim, collect());
            $hadir = $records->where('status_kehadiran', 'Hadir')->count();
            $izin  = $records->where('status_kehadiran', 'Izin')->count();
            $sakit = $records->where('status_kehadiran', 'Sakit')->count();
            $alpha = $records->where('status_kehadiran', 'Alpha')->count();

            $totalProgres = (float) $records->sum('progres');
            if ($totalProgres === 0.0 && $hadir > 0) {
                $totalProgres = $hadir * 10;
            }

            $progresPersen = min(100, max(0, $totalProgres));

            return [
                'nim'          => $mhs->nim,
                'nama_lengkap' => $mhs->nama_lengkap ?? $mhs->nama ?? '-',
                'status'       => '-',
                'hadir'        => $hadir,
                'izin'         => $izin,
                'sakit'        => $sakit,
                'alpha'        => $alpha,
                'progres'      => $progresPersen,
                'layak_ujian'  => $progresPersen >= 75,
            ];
        });
    }

    public function exportCsv(): StreamedResponse
    {
        $items = $this->dataRekap;
        $namaKelas = $this->kelasList[$this->kelasId] ?? 'Semua-Kelas';
        $slugKelas = Str::slug($namaKelas);
        $isSemua = $this->isSemuaPertemuan();

        $namaFile = $isSemua
            ? "rekap-absensi-{$slugKelas}-semua-pertemuan.csv"
            : "rekap-absensi-{$slugKelas}-pertemuan-{$this->pertemuan}.csv";

        return response()->streamDownload(function () use ($items, $isSemua) {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            if (! $isSemua) {
                fputcsv($handle, [
                    'NIM',
                    'Nama Lengkap',
                    'Pertemuan',
                    'Status Kehadiran',
                    'Progres (%)',
                    'Kelayakan Ujian',
                ], ';');

                foreach ($items as $row) {
                    fputcsv($handle, [
                        $row['nim'],
                        $row['nama_lengkap'],
                        $this->pertemuan,
                        $row['status'],
                        rtrim(rtrim(number_format((float) $row['progres'], 2, '.', ''), '0'), '.'),
                        $row['layak_ujian'] ? 'Layak' : 'Belum Layak',
                    ], ';');
                }
            } else {
                fputcsv($handle, [
                    'NIM',
                    'Nama Lengkap',
                    'Hadir',
                    'Izin',
                    'Sakit',
                    'Alpha',
                    'Progres (%)',
                    'Kelayakan Ujian',
                ], ';');

                foreach ($items as $row) {
                    fputcsv($handle, [
                        $row['nim'],
                        $row['nama_lengkap'],
                        $row['hadir'],
                        $row['izin'],
                        $row['sakit'],
                        $row['alpha'],
                        rtrim(rtrim(number_format((float) $row['progres'], 2, '.', ''), '0'), '.'),
                        $row['layak_ujian'] ? 'Layak' : 'Belum Layak',
                    ], ';');
                }
            }

            fclose($handle);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}