<?php

namespace App\Filament\Widgets;

use App\Models\JadwalLab;
use App\Models\Ruangan;
use Carbon\Carbon;
use Filament\Widgets\Widget;

class CustomAdminDashboard extends Widget
{
    protected static string $view = 'filament.widgets.custom-admin-dashboard';

    protected int | string | array $columnSpan = 'full';

    public function getViewData(): array
    {
        // WIB + bahasa Indonesia (supaya "Selasa", bukan "Tuesday")
        $now = Carbon::now('Asia/Jakarta')->locale('id');
        $hariIni = $now->isoFormat('dddd');
        $currentTime = $now->format('H:i:s');

        $semester = 'Semester Ganjil 2026/2027';

        // Pakai NAMA RELASI, bukan nama kolom
        $sesiHariIni = JadwalLab::with(['mataKuliah', 'ruangan', 'dosen'])
            ->where('hari', $hariIni)
            ->orderBy('jam_mulai', 'asc')
            ->get();

        $jumlahBerlangsung = 0;
        $jumlahSelesai = 0;
        $jumlahAkanDatang = 0;
        $detailBerlangsung = null;
        $detailAkanDatang = null;

        foreach ($sesiHariIni as $sesi) {
            if ($currentTime >= $sesi->jam_mulai && $currentTime <= $sesi->jam_selesai) {
                $sesi->status_teks = 'Berlangsung';
                $jumlahBerlangsung++;
                $detailBerlangsung ??= $sesi;
            } elseif ($currentTime > $sesi->jam_selesai) {
                $sesi->status_teks = 'Selesai';
                $jumlahSelesai++;
            } else {
                $sesi->status_teks = 'Akan datang';
                $jumlahAkanDatang++;
                $detailAkanDatang ??= $sesi;
            }
        }

        $jumlahRuangAktif = $sesiHariIni->pluck('id_ruangan')->unique()->count();

        // Status tiap ruangan
        $ruangans = Ruangan::all();

        foreach ($ruangans as $ruang) {
            $sesiRuang = $sesiHariIni->where('id_ruangan', $ruang->getKey());

            $sesiAktif = $sesiRuang->first(
                fn ($s) => $currentTime >= $s->jam_mulai && $currentTime <= $s->jam_selesai
            );

            $sesiBerikutnya = $sesiRuang->first(
                fn ($s) => $currentTime < $s->jam_mulai
            );

            if ($sesiAktif) {
                $ruang->status_teks = 'Terpakai';
                $ruang->keterangan = ($sesiAktif->mataKuliah->nama_matkul ?? '-')
                    . ' · ' . $sesiAktif->nama_kelas
                    . ', sampai ' . Carbon::parse($sesiAktif->jam_selesai)->format('H:i');
            } elseif ($sesiBerikutnya) {
                $ruang->status_teks = 'Kosong';
                $ruang->keterangan = 'Berikutnya: '
                    . ($sesiBerikutnya->mataKuliah->nama_matkul ?? '-')
                    . ', ' . Carbon::parse($sesiBerikutnya->jam_mulai)->format('H:i');
            } else {
                $ruang->status_teks = 'Kosong';
                $ruang->keterangan = 'Tidak ada sesi lagi hari ini';
            }
        }

        return [
            'hariIni'           => $now->isoFormat('dddd, D MMMM Y'),
            'semester'          => $semester,
            'sesiHariIni'       => $sesiHariIni,
            'totalSesi'         => $sesiHariIni->count(),
            'jumlahRuangAktif'  => $jumlahRuangAktif,
            'jumlahBerlangsung' => $jumlahBerlangsung,
            'jumlahSelesai'     => $jumlahSelesai,
            'jumlahAkanDatang'  => $jumlahAkanDatang,
            'detailBerlangsung' => $detailBerlangsung,
            'detailAkanDatang'  => $detailAkanDatang,
            'ruangans'          => $ruangans,
        ];
    }
}