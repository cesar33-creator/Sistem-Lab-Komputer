<?php

namespace App\Filament;

use App\Filament\Resources\AbsensiResource;
use App\Filament\Resources\JadwalLabResource;
use App\Filament\Resources\KelasResource;
use App\Filament\Resources\ModulResource;
use App\Filament\Resources\NilaiResource;
use App\Filament\Resources\PertemuanResource;
use App\Filament\Resources\TugasResource;
use Filament\Facades\Filament;
use Filament\GlobalSearch\Contracts\GlobalSearchProvider;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\GlobalSearch\GlobalSearchResults;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DosenGlobalSearchProvider implements GlobalSearchProvider
{
    public function getResults(string $query): ?GlobalSearchResults
    {
        if (Filament::getCurrentPanel()?->getId() !== 'dosen' || ! Auth::guard('dosen')->check()) {
            return null;
        }

        $query = trim($query);
        $results = GlobalSearchResults::make();

        if ($query === '') {
            return $results;
        }

        $menus = collect([
            'Dashboard' => DosenDashboard::getUrl(panel: 'dosen'),
            'Kelas Saya' => KelasResource::getUrl(panel: 'dosen'),
            'Jadwal Lab' => JadwalLabResource::getUrl(panel: 'dosen'),
            'Pertemuan' => PertemuanResource::getUrl(panel: 'dosen'),
            'Modul' => ModulResource::getUrl(panel: 'dosen'),
            'Tugas' => TugasResource::getUrl(panel: 'dosen'),
            'Absensi' => AbsensiResource::getUrl(panel: 'dosen'),
            'Input Nilai' => NilaiResource::getUrl(panel: 'dosen'),
            'Edit Biodata' => EditBiodataDosen::getUrl(panel: 'dosen'),
        ])->filter(fn (string $url, string $label): bool => Str::contains(mb_strtolower($label), mb_strtolower($query)))
            ->map(fn (string $url, string $label): GlobalSearchResult => new GlobalSearchResult($label, $url))
            ->values();

        if ($menus->isNotEmpty()) {
            $results->category('Menu', $menus);
        }

        $nidn = (string) Auth::guard('dosen')->id();
        $term = '%'.$query.'%';
        $matches = static function (Builder $builder, array $columns) use ($term): void {
            $builder->where(function (Builder $builder) use ($columns, $term): void {
                foreach ($columns as $column) {
                    $builder->orWhere($column, 'like', $term);
                }
            });
        };
        $add = static function (string $category, $records) use ($results): void {
            if ($records->isNotEmpty()) {
                $results->category($category, $records);
            }
        };

        $schedules = DB::table('jadwal_labs as jadwal')
            ->leftJoin('mata_kuliahs as matkul', 'matkul.id', '=', 'jadwal.id_matkul')
            ->leftJoin('ruangans as ruangan', 'ruangan.id', '=', 'jadwal.id_ruangan')
            ->where('jadwal.nidn_dosen', $nidn);
        $matches($schedules, ['jadwal.nama_kelas', 'jadwal.hari', 'matkul.nama_matkul', 'ruangan.nama_ruangan']);
        $schedules = $schedules->select('jadwal.id', 'jadwal.nama_kelas', 'jadwal.hari', 'jadwal.jam_mulai', 'matkul.nama_matkul', 'ruangan.nama_ruangan')
            ->orderBy('jadwal.id')->limit(5)->get();
        $add('Kelas', $schedules->map(fn ($row) => new GlobalSearchResult(
            $row->nama_kelas.' - '.($row->nama_matkul ?? 'Mata kuliah tidak diketahui'),
            KelasResource::getUrl(panel: 'dosen'),
        )));
        $add('Jadwal Lab', $schedules->map(fn ($row) => new GlobalSearchResult(
            $row->nama_kelas.' - '.($row->nama_matkul ?? 'Mata kuliah tidak diketahui'),
            JadwalLabResource::getUrl(panel: 'dosen'),
            ['Jadwal' => $row->hari.' '.substr($row->jam_mulai, 0, 5), 'Ruangan' => $row->nama_ruangan ?? '-'],
        )));

        $meetings = DB::table('pertemuans as pertemuan')
            ->join('jadwal_labs as jadwal', 'jadwal.id', '=', 'pertemuan.id_jadwal')
            ->leftJoin('mata_kuliahs as matkul', 'matkul.id', '=', 'jadwal.id_matkul')
            ->where('jadwal.nidn_dosen', $nidn);
        $matches($meetings, ['pertemuan.pertemuan_ke', 'pertemuan.tanggal', 'jadwal.nama_kelas', 'matkul.nama_matkul']);
        $add('Pertemuan', $meetings->select('pertemuan.id', 'pertemuan.pertemuan_ke', 'pertemuan.tanggal', 'jadwal.nama_kelas', 'matkul.nama_matkul')
            ->orderByDesc('pertemuan.id')->limit(5)->get()
            ->map(fn ($row) => new GlobalSearchResult(
                'Pertemuan '.$row->pertemuan_ke.' - '.($row->nama_matkul ?? '-'),
                PertemuanResource::getUrl('edit', ['record' => $row->id], panel: 'dosen'),
                ['Kelas' => $row->nama_kelas, 'Tanggal' => $row->tanggal],
            )));

        $modules = DB::table('moduls')->where('nidn_dosen', $nidn)->whereNotNull('id_kelas');
        $matches($modules, ['nama_modul', 'isi_pengumuman']);
        $add('Modul', $modules->select('id', 'nama_modul')->orderByDesc('id')->limit(5)->get()
            ->map(fn ($row) => new GlobalSearchResult(
                $row->nama_modul,
                ModulResource::getUrl('edit', ['record' => $row->id], panel: 'dosen'),
            )));

        $tasks = DB::table('tugas')->where('nidn_dosen', $nidn);
        $matches($tasks, ['judul_tugas', 'deskripsi']);
        $add('Tugas', $tasks->select('judul_tugas', 'deadline')->orderByDesc('id')->limit(5)->get()
            ->map(fn ($row) => new GlobalSearchResult(
                $row->judul_tugas,
                TugasResource::getUrl(panel: 'dosen'),
                ['Tenggat' => $row->deadline ?? '-'],
            )));

        $attendance = DB::table('absensis as absensi')
            ->join('pertemuans as pertemuan', 'pertemuan.id', '=', 'absensi.id_pertemuan')
            ->join('jadwal_labs as jadwal', 'jadwal.id', '=', 'pertemuan.id_jadwal')
            ->join('mahasiswas as mahasiswa', function ($join): void {
                $join->on('mahasiswa.nim', '=', 'absensi.nim')->on('mahasiswa.id_kelas', '=', 'jadwal.id_kelas');
            })
            ->leftJoin('mata_kuliahs as matkul', 'matkul.id', '=', 'jadwal.id_matkul')
            ->where('jadwal.nidn_dosen', $nidn);
        $matches($attendance, ['mahasiswa.nim', 'mahasiswa.nama_lengkap', 'absensi.status_kehadiran']);
        $add('Absensi', $attendance->select('mahasiswa.nim', 'mahasiswa.nama_lengkap', 'jadwal.id as jadwal_id', 'jadwal.nama_kelas', 'matkul.nama_matkul', 'pertemuan.pertemuan_ke', 'absensi.status_kehadiran')
            ->orderByDesc('absensi.id')->limit(5)->get()
            ->map(fn ($row) => new GlobalSearchResult(
                $row->nama_lengkap.' - '.$row->nim,
                AbsensiResource::getUrl('index', ['jadwalId' => $row->jadwal_id], panel: 'dosen'),
                ['Kelas' => $row->nama_kelas.' - '.($row->nama_matkul ?? '-'), 'Pertemuan' => $row->pertemuan_ke.' · '.$row->status_kehadiran],
            )));

        $grades = DB::table('nilais as nilai')
            ->join('mahasiswas as mahasiswa', function ($join): void {
                $join->on('mahasiswa.nim', '=', 'nilai.nim')->on('mahasiswa.id_kelas', '=', 'nilai.id_kelas');
            })
            ->join('kelas', 'kelas.id', '=', 'nilai.id_kelas')
            ->join('mata_kuliahs as matkul', 'matkul.id', '=', 'nilai.id_matkul')
            ->whereExists(function (Builder $query) use ($nidn): void {
                $query->selectRaw('1')->from('jadwal_labs as jadwal')
                    ->whereColumn('jadwal.id_kelas', 'nilai.id_kelas')
                    ->whereColumn('jadwal.id_matkul', 'nilai.id_matkul')
                    ->where('jadwal.nidn_dosen', $nidn);
            });
        $matches($grades, ['mahasiswa.nim', 'mahasiswa.nama_lengkap', 'kelas.nama_kelas', 'matkul.nama_matkul', 'nilai.grade']);
        $add('Nilai', $grades->select('mahasiswa.nim', 'mahasiswa.nama_lengkap', 'nilai.id_kelas', 'nilai.id_matkul', 'nilai.semester', 'nilai.grade', 'kelas.nama_kelas', 'matkul.nama_matkul')
            ->orderBy('mahasiswa.nama_lengkap')->limit(5)->get()
            ->map(fn ($row) => new GlobalSearchResult(
                $row->nama_lengkap.' - '.$row->nim,
                NilaiResource::getUrl('index', [
                    'selectedClass' => $row->id_kelas.':'.$row->id_matkul,
                    'selectedSemester' => $row->semester === null ? 'unknown' : (string) $row->semester,
                ], panel: 'dosen'),
                ['Kelas' => $row->nama_kelas.' - '.$row->nama_matkul, 'Grade' => $row->grade ?? '-'],
            )));

        return $results;
    }
}
