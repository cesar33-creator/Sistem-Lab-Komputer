<x-filament-panels::page>
    <style>
        .nilai-mhs-wrap { display: flex; flex-direction: column; gap: 20px; }
        .nilai-mhs-filter { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; }
        .nilai-mhs-select { width: 240px; max-width: 100%; padding: 9px 36px 9px 12px; border: 1px solid #d1d5db; border-radius: 7px; color: #1f2937; font-size: 13px; appearance: none !important; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='m5 7.5 5 5 5-5' stroke='%236b7280' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") no-repeat right 11px center / 16px 16px !important; }
        .nilai-mhs-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
        .nilai-mhs-card, .nilai-mhs-table-card { background: #fff; border-radius: 12px; box-shadow: 0 1px 2px rgba(15, 23, 42, .12); }
        .nilai-mhs-card { min-width: 0; padding: 20px 22px; }
        .nilai-mhs-label { color: #6b7280; font-size: 12px; font-weight: 500; }
        .nilai-mhs-value { margin-top: 8px; color: #1f2937; font-size: 25px; line-height: 1.15; font-weight: 500; }
        .nilai-mhs-detail { margin-top: 9px; color: #6b7280; font-size: 12px; }
        .nilai-mhs-detail.is-positive { color: #16a34a; }
        .nilai-mhs-detail.is-attention { color: #b91c1c; }
        .nilai-mhs-table-card { overflow-x: auto; }
        .nilai-mhs-table { width: 100%; min-width: 690px; border-collapse: collapse; text-align: left; }
        .nilai-mhs-table th { padding: 14px 16px; background: #f9fafb; color: #6b7280; font-size: 12px; font-weight: 500; white-space: nowrap; }
        .nilai-mhs-table td { padding: 16px; border-top: 1px solid #e5e7eb; color: #1f2937; font-size: 12px; }
        .nilai-mhs-table th:first-child { border-top-left-radius: 12px; }
        .nilai-mhs-table th:last-child { border-top-right-radius: 12px; }
        .nilai-mhs-final { font-weight: 700; }
        .nilai-mhs-badge { display: inline-flex; min-width: 28px; justify-content: center; padding: 4px 8px; border-radius: 999px; background: #f3f4f6; color: #4b5563; font-size: 11px; font-weight: 700; }
        .nilai-mhs-badge.a { background: #dcfce7; color: #15803d; }
        .nilai-mhs-badge.b { background: #dbeafe; color: #1d4ed8; }
        .nilai-mhs-badge.c { background: #fef3c7; color: #b45309; }
        .nilai-mhs-badge.d { background: #ffedd5; color: #c2410c; }
        .nilai-mhs-badge.e { background: #fee2e2; color: #b91c1c; }
        .nilai-mhs-empty { padding: 28px 16px !important; color: #6b7280 !important; text-align: center; }
        .dark .nilai-mhs-card, .dark .nilai-mhs-table-card { background: #111827; }
        .dark .nilai-mhs-select { background-color: #1f2937 !important; border-color: #4b5563; color: #f3f4f6; }
        .dark .nilai-mhs-value, .dark .nilai-mhs-table td { color: #f3f4f6; }
        .dark .nilai-mhs-table th { background: #1f2937; color: #d1d5db; }
        .dark .nilai-mhs-table td { border-top-color: #374151; }
        .dark .nilai-mhs-label, .dark .nilai-mhs-detail:not(.is-positive):not(.is-attention), .dark .nilai-mhs-empty { color: #9ca3af !important; }
        @media (max-width: 800px) { .nilai-mhs-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 500px) { .nilai-mhs-summary { grid-template-columns: minmax(0, 1fr); } .nilai-mhs-card { padding: 16px; } }
    </style>

    @php
        $grades = $this->studentGrades;
        $summary = $this->studentGradeSummary;
        $formatScore = static function ($value): string {
            return $value === null ? '-' : rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
        };
    @endphp

    <div class="nilai-mhs-wrap">
        <div class="nilai-mhs-filter">
            <label class="nilai-mhs-label" for="semester-nilai-mahasiswa">Pilih Semester</label>
            <select id="semester-nilai-mahasiswa" class="nilai-mhs-select" wire:model.live="studentSemester">
                <option value="all">Semua Semester</option>
                @for ($semester = 1; $semester <= 8; $semester++)
                    <option value="{{ $semester }}">Semester {{ $semester }} ({{ $semester % 2 ? 'Ganjil' : 'Genap' }})</option>
                @endfor
                <option value="unknown">Semester belum ditentukan</option>
            </select>
        </div>
        <div class="nilai-mhs-summary" aria-label="Ringkasan nilai praktikum">
            <section class="nilai-mhs-card">
                <h2 class="nilai-mhs-label">Rata-rata {{ $studentSemester === 'all' ? 'Keseluruhan' : 'Semester' }}</h2>
                <p class="nilai-mhs-value">{{ $formatScore($summary['average']) }}</p>
                <p class="nilai-mhs-detail is-positive">
                    {{ $summary['averageGrade'] ? 'Grade ' . $summary['averageGrade'] : 'Belum ada nilai' }}
                </p>
            </section>
            <section class="nilai-mhs-card">
                <h2 class="nilai-mhs-label">Nilai Tertinggi</h2>
                <p class="nilai-mhs-value">{{ $formatScore($summary['highest']?->nilai_akhir) }}</p>
                <p class="nilai-mhs-detail">{{ $summary['highest']?->mataKuliah?->nama_matkul ?? 'Belum ada nilai' }}</p>
            </section>
            <section class="nilai-mhs-card">
                <h2 class="nilai-mhs-label">Perlu Ditingkatkan</h2>
                <p class="nilai-mhs-value">{{ $formatScore($summary['lowest']?->nilai_akhir) }}</p>
                <p class="nilai-mhs-detail is-attention">
                    @if ($summary['lowest'])
                        {{ $summary['lowest']->mataKuliah?->nama_matkul ?? 'Mata kuliah tidak tersedia' }} · Grade {{ $summary['lowest']->grade ?? '-' }}
                    @else
                        Belum ada nilai
                    @endif
                </p>
            </section>
        </div>

        <section class="nilai-mhs-table-card" aria-label="Daftar nilai praktikum">
            <table class="nilai-mhs-table">
                <thead>
                    <tr>
                        <th scope="col">Mata Kuliah</th>
                        <th scope="col">Modul</th>
                        <th scope="col">Tugas</th>
                        <th scope="col">UTS</th>
                        <th scope="col">UAS</th>
                        <th scope="col">Rata-rata Akhir</th>
                        <th scope="col">Grade</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($grades as $grade)
                        <tr wire:key="nilai-mahasiswa-{{ $grade->id }}">
                            <td>{{ $grade->mataKuliah?->nama_matkul ?? 'Mata kuliah tidak tersedia' }}</td>
                            <td>{{ $formatScore($grade->nilai_modul) }}</td>
                            <td>{{ $formatScore($grade->nilai_tugas) }}</td>
                            <td>{{ $formatScore($grade->nilai_uts) }}</td>
                            <td>{{ $formatScore($grade->nilai_uas) }}</td>
                            <td class="nilai-mhs-final">{{ $formatScore($grade->nilai_akhir) }}</td>
                            <td><span class="nilai-mhs-badge {{ strtolower($grade->grade ?? '') }}">{{ $grade->grade ?? '-' }}</span></td>
                        </tr>
                    @empty
                        <tr><td class="nilai-mhs-empty" colspan="7">Belum ada nilai praktikum yang tersedia.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</x-filament-panels::page>
