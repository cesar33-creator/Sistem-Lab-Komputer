<x-filament-panels::page>
    @php
        $data = $this->dashboardData;
        $student = $data['student'];
        $initials = collect(preg_split('/\s+/u', trim((string) $student->nama_lengkap)))
            ->filter()
            ->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    @endphp

    <style>
        .md-wrap { display: flex; flex-direction: column; gap: 20px; }
        .md-profile, .md-stat, .md-panel { background: #fff; border: 1px solid #f1f2f4; border-radius: 12px; box-shadow: 0 1px 3px rgba(15, 23, 42, .04); }
        .md-profile { display: flex; align-items: center; gap: 16px; padding: 20px; }
        .md-avatar { flex: 0 0 48px; height: 48px; display: grid; place-items: center; border-radius: 50%; background: #a50f12; color: #fff; font-size: 15px; font-weight: 700; }
        .md-profile-info { min-width: 0; flex: 1; }
        .md-name, .md-panel-title { margin: 0; color: #172033; font-size: 16px; font-weight: 700; overflow-wrap: anywhere; }
        .md-muted { color: #6b7280; font-size: 12px; line-height: 1.5; overflow-wrap: anywhere; }
        .md-tags { display: flex; flex-wrap: wrap; gap: 8px; }
        .md-tag, .md-badge { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 999px; background: #fee2e2; color: #a50f12; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .md-tag.neutral, .md-badge.neutral { background: #f3f4f6; color: #4b5563; }
        .md-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
        .md-stat { min-width: 0; padding: 20px; }
        .md-stat-label { min-height: 18px; color: #6b7280; font-size: 12px; font-weight: 500; }
        .md-stat-value { margin: 8px 0 5px; color: #172033; font-size: 27px; font-weight: 500; line-height: 1.1; }
        .md-stat-note { color: #6b7280; font-size: 12px; line-height: 1.5; }
        .md-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
        .md-panel { min-width: 0; padding: 20px; }
        .md-panel-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
        .md-link { flex-shrink: 0; color: #a50f12; font-size: 12px; font-weight: 600; text-decoration: none; }
        .md-link:hover { text-decoration: underline; }
        .md-schedule { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-left: 12px; border-left: 3px solid #a50f12; }
        .md-schedule + .md-schedule { margin-top: 16px; }
        .md-schedule.done { border-color: #9ca3af; }
        .md-item-title { color: #1f2937; font-size: 13px; font-weight: 600; overflow-wrap: anywhere; }
        .md-announcement + .md-announcement { margin-top: 14px; padding-top: 14px; border-top: 1px solid #f3f4f6; }
        .md-announcement-body { margin-top: 4px; white-space: pre-line; }
        .md-empty { padding: 20px 0; color: #6b7280; font-size: 13px; line-height: 1.5; text-align: center; }
        .dark .md-profile, .dark .md-stat, .dark .md-panel { background: #111827; border-color: #1f2937; }
        .dark .md-name, .dark .md-panel-title, .dark .md-stat-value, .dark .md-item-title { color: #f3f4f6; }
        .dark .md-muted, .dark .md-stat-label, .dark .md-stat-note, .dark .md-empty { color: #9ca3af; }
        .dark .md-link { color: #fca5a5; }
        .dark .md-tag.neutral, .dark .md-badge.neutral { background: #374151; color: #e5e7eb; }
        .dark .md-announcement + .md-announcement { border-color: #374151; }
        @media (max-width: 1050px) { .md-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 700px) { .md-grid { grid-template-columns: 1fr; } .md-profile { flex-wrap: wrap; } .md-tags { width: 100%; padding-left: 64px; } }
        @media (max-width: 420px) { .md-stats { grid-template-columns: 1fr; gap: 12px; } .md-stat { padding: 16px; } .md-tags { padding-left: 0; } .md-schedule { align-items: flex-start; flex-wrap: wrap; } }
    </style>

    <div class="md-wrap">
        <section class="md-profile" aria-label="Profil mahasiswa">
            <div class="md-avatar" aria-hidden="true">{{ $initials ?: 'M' }}</div>
            <div class="md-profile-info">
                <h2 class="md-name">{{ $student->nama_lengkap ?: 'Mahasiswa' }}</h2>
                <p class="md-muted">NIM {{ $student->nim }}</p>
            </div>
            <div class="md-tags">
                <span class="md-tag">{{ $student->programStudi?->nama_prodi ?: 'Program studi belum tersedia' }}</span>
                <span class="md-tag neutral">{{ $student->semester ? 'Semester '.$student->semester : 'Semester belum tersedia' }}</span>
            </div>
        </section>

        <section class="md-stats" aria-label="Ringkasan praktikum">
            <article class="md-stat">
                <h2 class="md-stat-label">Kehadiran Praktikum</h2>
                <p class="md-stat-value">{{ $data['attendancePercent'] === null ? '—' : $data['attendancePercent'].'%' }}</p>
                <p class="md-stat-note">
                    {{ $data['attendanceTotal'] ? $data['attendancePresent'].' dari '.$data['attendanceTotal'].' kehadiran tercatat' : 'Belum ada data kehadiran' }}
                </p>
            </article>
            <article class="md-stat">
                <h2 class="md-stat-label">Jadwal Hari Ini</h2>
                <p class="md-stat-value">{{ $data['today']->count() }} sesi</p>
                <p class="md-stat-note">{{ $data['next'] ? 'Berikutnya '.substr($data['next']->jam_mulai, 0, 5) : 'Tidak ada sesi berikutnya' }}</p>
            </article>
            <article class="md-stat">
                <h2 class="md-stat-label">Tugas Belum Dikumpul</h2>
                <p class="md-stat-value">{{ $data['pendingCount'] }}</p>
                <p class="md-stat-note">
                    {{ $data['nextDeadline'] ? 'Tenggat berikutnya '.\Carbon\Carbon::parse($data['nextDeadline'])->translatedFormat('d M Y, H:i') : 'Tidak ada tenggat berikutnya' }}
                </p>
                <a class="md-link" href="{{ \App\Filament\Resources\TugasResource::getUrl('index', panel: 'mahasiswa') }}">Lihat tugas</a>
            </article>
        </section>

        <div class="md-grid">
            <section class="md-panel" aria-labelledby="md-today-title">
                <div class="md-panel-head">
                    <h2 class="md-panel-title" id="md-today-title">Jadwal Hari Ini</h2>
                    <a class="md-link" href="{{ \App\Filament\Resources\JadwalLabResource::getUrl('index', panel: 'mahasiswa') }}">Lihat jadwal</a>
                </div>
                @forelse ($data['today'] as $schedule)
                    @php
                        $finished = $schedule->jam_selesai <= $data['time'];
                        $ongoing = $schedule->jam_mulai <= $data['time'] && ! $finished;
                        $status = $finished ? 'Selesai' : ($ongoing ? 'Berlangsung' : ($data['next']?->id === $schedule->id ? 'Berikutnya' : 'Akan datang'));
                    @endphp
                    <div class="md-schedule {{ $finished ? 'done' : '' }}">
                        <div>
                            <p class="md-item-title">{{ $schedule->mataKuliah?->nama_matkul ?? 'Mata kuliah tidak diketahui' }}</p>
                            <p class="md-muted">{{ $schedule->hari }} · {{ substr($schedule->jam_mulai, 0, 5) }}–{{ substr($schedule->jam_selesai, 0, 5) }} · {{ $schedule->ruangan?->nama_ruangan ?? 'Ruangan belum ditentukan' }}</p>
                        </div>
                        <span class="md-badge {{ $finished ? 'neutral' : '' }}">{{ $status }}</span>
                    </div>
                @empty
                    <p class="md-empty">Tidak ada jadwal praktikum hari ini.</p>
                @endforelse
            </section>

            <section class="md-panel" aria-labelledby="md-announcements-title">
                <div class="md-panel-head">
                    <h2 class="md-panel-title" id="md-announcements-title">Pengumuman Terbaru</h2>
                    <a class="md-link" href="{{ \App\Filament\Resources\ModulResource::getUrl('index', panel: 'mahasiswa') }}">Lihat semua</a>
                </div>
                @forelse ($data['announcements'] as $announcement)
                    <article class="md-announcement">
                        <h3 class="md-item-title">{{ $announcement->nama_modul }}</h3>
                        <p class="md-muted">{{ $announcement->tanggal ? \Carbon\Carbon::parse($announcement->tanggal)->translatedFormat('d M Y') : 'Tanggal tidak tersedia' }}</p>
                        <p class="md-muted md-announcement-body">{{ $announcement->isi_pengumuman }}</p>
                    </article>
                @empty
                    <p class="md-empty">Belum ada pengumuman terbaru.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-filament-panels::page>
