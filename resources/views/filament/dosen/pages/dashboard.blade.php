<x-filament-panels::page>
    @php
        $data = $this->dashboardData;
        $dosen = $data['dosen'];
        $initials = collect(preg_split('/\s+/u', trim($dosen->nama_dosen)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    @endphp

    <style>
        .dd-wrap { display: flex; flex-direction: column; gap: 20px; }
        .dd-profile, .dd-stat, .dd-panel { background: #fff; border: 1px solid #f1f2f4; border-radius: 12px; box-shadow: 0 1px 3px rgba(15, 23, 42, .04); }
        .dd-profile { display: flex; align-items: center; gap: 16px; padding: 20px; }
        .dd-avatar { flex: 0 0 48px; height: 48px; display: grid; place-items: center; border-radius: 50%; background: #a50f12; color: #fff; font-size: 15px; font-weight: 700; }
        .dd-profile-info { min-width: 0; flex: 1; }
        .dd-name, .dd-panel-title { margin: 0; color: #172033; font-size: 16px; font-weight: 700; }
        .dd-muted { color: #6b7280; font-size: 12px; line-height: 1.5; }
        .dd-tags { display: flex; flex-wrap: wrap; gap: 8px; }
        .dd-tag, .dd-badge { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 999px; background: #fee2e2; color: #a50f12; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .dd-tag.neutral, .dd-badge.neutral { background: #f3f4f6; color: #4b5563; }
        .dd-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px; }
        .dd-stat { min-width: 0; padding: 20px; }
        .dd-stat-label { min-height: 18px; color: #6b7280; font-size: 12px; font-weight: 500; }
        .dd-stat-value { margin: 8px 0 5px; color: #172033; font-size: 27px; font-weight: 500; line-height: 1.1; }
        .dd-stat-note { color: #6b7280; font-size: 12px; }
        .dd-stat-note.alert { color: #b91c1c; }
        .dd-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
        .dd-panel { min-width: 0; padding: 20px; }
        .dd-panel-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 16px; }
        .dd-link { color: #a50f12; font-size: 12px; font-weight: 600; text-decoration: none; }
        .dd-link:hover { text-decoration: underline; }
        button.dd-link { border: 0; padding: 0; background: transparent; cursor: pointer; }
        .dd-schedule { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 0 0 0 12px; border-left: 3px solid #a50f12; }
        .dd-schedule + .dd-schedule { margin-top: 16px; }
        .dd-schedule.done { border-color: #9ca3af; }
        .dd-item-title { color: #1f2937; font-size: 13px; font-weight: 600; overflow-wrap: anywhere; }
        .dd-student { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 0; }
        .dd-student + .dd-student { border-top: 1px solid #f3f4f6; }
        .dd-empty { padding: 20px 0; color: #6b7280; font-size: 13px; line-height: 1.5; text-align: center; }
        .dd-footnote { margin-top: 14px; color: #6b7280; font-size: 11px; line-height: 1.5; }
        .dark .dd-profile, .dark .dd-stat, .dark .dd-panel { background: #111827; border-color: #1f2937; }
        .dark .dd-name, .dark .dd-panel-title, .dark .dd-stat-value, .dark .dd-item-title { color: #f3f4f6; }
        .dark .dd-muted, .dark .dd-stat-label, .dark .dd-stat-note, .dark .dd-footnote, .dark .dd-empty { color: #9ca3af; }
        .dark .dd-stat-note.alert, .dark .dd-link { color: #fca5a5; }
        .dark .dd-tag.neutral, .dark .dd-badge.neutral { background: #374151; color: #e5e7eb; }
        .dark .dd-student + .dd-student { border-color: #374151; }
        @media (max-width: 1050px) { .dd-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 700px) { .dd-grid { grid-template-columns: 1fr; } .dd-profile { flex-wrap: wrap; } .dd-tags { width: 100%; padding-left: 64px; } }
        @media (max-width: 420px) { .dd-stats { grid-template-columns: 1fr; gap: 12px; } .dd-stat { padding: 16px; } .dd-tags { padding-left: 0; } }
    </style>

    <div class="dd-wrap">
        <section class="dd-profile" aria-label="Profil dosen">
            @if ($dosen->foto)
                <img class="dd-avatar" src="{{ route('dosen.foto') }}" alt="Foto {{ $dosen->nama_dosen }}" style="object-fit: cover;">
            @else
                <div class="dd-avatar" aria-hidden="true">{{ $initials ?: 'D' }}</div>
            @endif
            <div class="dd-profile-info">
                <h2 class="dd-name">{{ $dosen->nama_dosen }}</h2>
                <p class="dd-muted">NIDN {{ $dosen->nidn }}@if ($dosen->programStudi?->nama_prodi) · {{ $dosen->programStudi->nama_prodi }}@endif</p>
            </div>
            <div class="dd-tags">
                @if ($dosen->programStudi?->nama_prodi)<span class="dd-tag">{{ $dosen->programStudi->nama_prodi }}</span>@endif
                <span class="dd-tag neutral">Dosen Pengampu</span>
            </div>
        </section>

        <section class="dd-stats" aria-label="Ringkasan mengajar">
            <article class="dd-stat">
                <h2 class="dd-stat-label">Kelas Diampu</h2>
                <p class="dd-stat-value">{{ $data['classCount'] }}</p>
                <p class="dd-stat-note">Pasangan kelas dan mata kuliah</p>
            </article>
            <article class="dd-stat">
                <h2 class="dd-stat-label">Total Mahasiswa Diampu</h2>
                <p class="dd-stat-value">{{ $data['studentCount'] }}</p>
                <p class="dd-stat-note">Mahasiswa dari seluruh kelas yang diampu</p>
            </article>
            <article class="dd-stat">
                <h2 class="dd-stat-label">Jadwal Mengajar Hari Ini</h2>
                <p class="dd-stat-value">{{ $data['today']->count() }} sesi</p>
                <p class="dd-stat-note">{{ $data['next'] ? 'Berikutnya '.substr($data['next']->jam_mulai, 0, 5) : 'Tidak ada sesi berikutnya' }}</p>
            </article>
            <article class="dd-stat">
                <h2 class="dd-stat-label">Mahasiswa di Bawah 75%</h2>
                <p class="dd-stat-value">{{ $data['lowStudentCount'] }}</p>
                <p class="dd-stat-note {{ $data['lowStudentCount'] ? 'alert' : '' }}">{{ $data['lowStudentCount'] ? 'Perlu ditindaklanjuti' : 'Tidak ada yang terdeteksi' }}</p>
            </article>
        </section>

        <div class="dd-grid">
            <section class="dd-panel" aria-labelledby="dd-today-title">
                <div class="dd-panel-head">
                    <h2 class="dd-panel-title" id="dd-today-title">Jadwal Mengajar Hari Ini</h2>
                    <a class="dd-link" href="{{ \App\Filament\Resources\JadwalLabResource::getUrl('index') }}">Lihat jadwal</a>
                </div>
                @forelse ($data['today'] as $schedule)
                    @php
                        $finished = $schedule->jam_selesai <= $data['time'];
                        $ongoing = $schedule->jam_mulai <= $data['time'] && ! $finished;
                        $status = $finished ? 'Selesai' : ($ongoing ? 'Berlangsung' : ($data['next']?->id === $schedule->id ? 'Berikutnya' : 'Akan datang'));
                    @endphp
                    <div class="dd-schedule {{ $finished ? 'done' : '' }}">
                        <div>
                            <p class="dd-item-title">{{ $schedule->mataKuliah?->nama_matkul ?? 'Mata kuliah tidak diketahui' }}</p>
                            <p class="dd-muted">{{ $schedule->hari }} · {{ substr($schedule->jam_mulai, 0, 5) }}–{{ substr($schedule->jam_selesai, 0, 5) }} · {{ $schedule->ruangan?->nama_ruangan ?? 'Ruangan belum ditentukan' }} · {{ \App\Support\TeachingScheduleLabel::for($schedule) }}</p>
                        </div>
                        <span class="dd-badge {{ $finished ? 'neutral' : '' }}">{{ $status }}</span>
                    </div>
                @empty
                    <p class="dd-empty">Tidak ada jadwal mengajar hari ini.</p>
                @endforelse
                <p class="dd-footnote">Jadwal berdasarkan hari pada jadwal lab status mengikuti jam saat ini.</p>
            </section>

            <section class="dd-panel" aria-labelledby="dd-attendance-title">
                <div class="dd-panel-head">
                    <h2 class="dd-panel-title" id="dd-attendance-title">Mahasiswa di Bawah 75%</h2>
                    @if ($data['lowAttendance']->count() > 5)
                        <button type="button" class="dd-link" wire:click="toggleLowAttendance">{{ $showAllLowAttendance ? 'Tampilkan lebih sedikit' : 'Lihat semua' }}</button>
                    @endif
                </div>
                @forelse ($showAllLowAttendance ? $data['lowAttendance'] : $data['lowAttendance']->take(5) as $student)
                    <div class="dd-student">
                        <div>
                            <a class="dd-item-title dd-link" href="{{ \App\Filament\Resources\AbsensiResource::getUrl('rekap', ['jadwalId' => $student->jadwal_id]) }}">{{ $student->nama_lengkap }}</a>
                            <p class="dd-muted">{{ $student->nim }} · {{ $student->nama_matkul }}</p>
                        </div>
                        <span class="dd-badge">{{ rtrim(rtrim(number_format($student->hadir * 100 / $student->total, 1), '0'), '.') }}%</span>
                    </div>
                @empty
                    <p class="dd-empty">Belum ada mahasiswa dengan kehadiran tercatat di bawah 75%.</p>
                @endforelse
                <p class="dd-footnote">Hadir dibagi jumlah absensi yang sudah dicatat per mahasiswa dan jadwal. Mahasiswa tanpa absensi belum dihitung.</p>
            </section>
        </div>
    </div>
</x-filament-panels::page>
