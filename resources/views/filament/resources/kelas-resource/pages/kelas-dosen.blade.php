<x-filament-panels::page>
    <style>
        .kelas-dosen-card { padding: 20px; border-radius: 12px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
        .kelas-dosen-title { margin: 0 0 10px; color: #1f2937; font-size: 16px; font-weight: 700; }
        .kelas-dosen-scroll { overflow-x: auto; }
        .kelas-dosen-table { width: 100%; min-width: 500px; border-collapse: collapse; text-align: left; }
        .kelas-dosen-table th { padding: 0 12px 10px; color: #6b7280; font-size: 11px; font-weight: 500; }
        .kelas-dosen-table td { padding: 13px 12px; border-top: 1px solid #e5e7eb; color: #1f2937; font-size: 12px; vertical-align: middle; }
        .kelas-dosen-table th:first-child, .kelas-dosen-table td:first-child { width: 55%; padding-left: 0; }
        .kelas-dosen-table th:last-child, .kelas-dosen-table td:last-child { padding-right: 0; }
        .kelas-dosen-course { display: block; font-weight: 600; }
        .kelas-dosen-class { display: block; margin-top: 3px; color: #6b7280; font-size: 11px; }
        .kelas-dosen-empty { padding: 28px 12px !important; color: #6b7280 !important; text-align: center; }
        .dark .kelas-dosen-card { background: #111827; }
        .dark .kelas-dosen-title, .dark .kelas-dosen-table td { color: #f3f4f6; }
        .dark .kelas-dosen-table td { border-top-color: #374151; }
        .dark .kelas-dosen-table th, .dark .kelas-dosen-class, .dark .kelas-dosen-empty { color: #9ca3af !important; }
        @media (max-width: 600px) { .kelas-dosen-card { padding: 16px; } }
    </style>

    <section class="kelas-dosen-card" aria-labelledby="kelas-diampu-title">
        <h2 id="kelas-diampu-title" class="kelas-dosen-title">Kelas Diampu</h2>
        <div class="kelas-dosen-scroll">
            <table class="kelas-dosen-table">
                <thead>
                    <tr>
                        <th scope="col">Mata Kuliah</th>
                        <th scope="col">Jam</th>
                        <th scope="col">Ruangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->teachingSchedules as $schedule)
                        <tr wire:key="kelas-diampu-{{ $schedule->id }}">
                            <td>
                                <span class="kelas-dosen-course">{{ $schedule->mataKuliah?->nama_matkul ?? '-' }}</span>
                                <span class="kelas-dosen-class">
                                    {{ $schedule->kelas?->nama_kelas ?? $schedule->nama_kelas }} · {{ $schedule->kelas?->mahasiswas_count ?? 0 }} mahasiswa
                                </span>
                            </td>
                            <td>{{ str_replace(':', '.', substr((string) $schedule->jam_mulai, 0, 5)) }}–{{ str_replace(':', '.', substr((string) $schedule->jam_selesai, 0, 5)) }}</td>
                            <td>{{ $schedule->ruangan?->nama_ruangan ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td class="kelas-dosen-empty" colspan="3">Belum ada kelas praktikum yang diampu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-filament-panels::page>
