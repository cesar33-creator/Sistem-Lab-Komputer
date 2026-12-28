<x-filament-panels::page>
    <style>
        .nilai-wrap { display: flex; flex-direction: column; gap: 18px; }
        .nilai-card { padding: 20px; border-radius: 12px; background: #fff; box-shadow: 0 1px 2px rgba(15,23,42,.08); }
        .nilai-toolbar { display: flex; align-items: flex-end; justify-content: space-between; gap: 18px; flex-wrap: wrap; }
        .nilai-field { display: flex; flex-direction: column; gap: 6px; min-width: 230px; }
        .nilai-label { color: #374151; font-size: 12px; font-weight: 600; }
        .nilai-select { width: 100%; min-height: 38px; padding: 8px 36px 8px 11px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; color: #1f2937; font-size: 12px; appearance: none !important; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='m5 7.5 5 5 5-5' stroke='%236b7280' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") !important; background-position: right 11px center !important; background-repeat: no-repeat !important; background-size: 16px 16px !important; }
        .nilai-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .nilai-button { min-height: 38px; padding: 0 14px; border: 0; border-radius: 6px; background: #fee2e2; color: #991b1b; font-size: 12px; font-weight: 600; cursor: pointer; }
        .nilai-button.primary { background: #a50f12; color: #fff; }
        .nilai-button:disabled { opacity: .5; cursor: not-allowed; }
        .nilai-heading { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 12px; }
        .nilai-title { margin: 0; color: #1f2937; font-size: 15px; font-weight: 700; }
        .nilai-note { color: #6b7280; font-size: 11px; }
        .nilai-scroll { overflow-x: auto; }
        .nilai-table { width: 100%; min-width: 800px; border-collapse: collapse; text-align: left; }
        .nilai-table th { padding: 8px; color: #6b7280; font-size: 11px; font-weight: 500; white-space: nowrap; }
        .nilai-table td { padding: 10px 8px; border-top: 1px solid #e5e7eb; color: #1f2937; font-size: 12px; vertical-align: middle; }
        .nilai-table th:first-child, .nilai-table td:first-child { padding-left: 0; }
        .nilai-table th:last-child, .nilai-table td:last-child { padding-right: 0; }
        .nilai-input { width: 62px; height: 34px; padding: 5px; border: 1px solid #d1d5db; border-radius: 5px; background: #fff; color: #1f2937; text-align: center; font-size: 12px; }
        .nilai-error { display: block; margin-top: 4px; color: #b91c1c; font-size: 11px; }
        .nilai-badge { display: inline-flex; min-width: 38px; justify-content: center; padding: 4px 8px; border-radius: 999px; background: #f3f4f6; color: #4b5563; font-size: 11px; font-weight: 600; }
        .nilai-badge.a { background: #dcfce7; color: #15803d; } .nilai-badge.b { background: #dbeafe; color: #1d4ed8; } .nilai-badge.c { background: #fef3c7; color: #b45309; } .nilai-badge.d { background: #ffedd5; color: #c2410c; } .nilai-badge.e { background: #fee2e2; color: #b91c1c; }
        .nilai-bottom { display: grid; grid-template-columns: 1fr 1.15fr; align-items: start; gap: 18px; }
        .nilai-bars { height: 125px; display: flex; align-items: end; gap: 18px; padding-top: 16px; }
        .nilai-bar-item { width: 42px; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; gap: 4px; font-size: 11px; color: #374151; }
        .nilai-bar { width: 34px; min-height: 3px; border-radius: 4px 4px 0 0; background: #16a34a; } .nilai-bar.b { background: #2563eb; } .nilai-bar.c { background: #d97706; } .nilai-bar.d { background: #c2410c; } .nilai-bar.e { background: #dc2626; }
        .nilai-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-top: 16px; }
        .nilai-summary-label { display: block; color: #6b7280; font-size: 11px; }
        .nilai-summary-value { display: block; margin-top: 6px; color: #1f2937; font-size: 21px; }
        .nilai-empty { padding: 25px 0 !important; color: #6b7280 !important; text-align: center; }
        .dark .nilai-card { background: #111827; } .dark .nilai-title, .dark .nilai-table td, .dark .nilai-label, .dark .nilai-summary-value, .dark .nilai-bar-item { color: #f3f4f6; }
        .dark .nilai-input, .dark .nilai-select { background-color: #1f2937; border-color: #4b5563; color: #f3f4f6; } .dark .nilai-table td { border-color: #374151; }
        @media (max-width: 800px) { .nilai-bottom { grid-template-columns: 1fr; } }
        @media (max-width: 500px) { .nilai-summary { grid-template-columns: repeat(2, 1fr); } .nilai-field { width: 100%; min-width: 0; } }
    </style>

    @php
        $options = $this->classOptions;
        $rows = $this->gradeRows;
        $summary = $this->summary;
        $maxCount = max(1, ...array_values($summary['counts']));
    @endphp

    <div class="nilai-wrap">
        <div class="nilai-card nilai-toolbar">
            <div class="nilai-field">
                <label class="nilai-label" for="nilai-kelas">Kelas (Mata Kuliah)</label>
                <select id="nilai-kelas" class="nilai-select" wire:model="selectedClass" @if ($selectedSemester !== '') wire:change="loadClass" @endif>
                    @if (empty($options)) <option value="">Belum ada kelas diampu</option> @endif
                    @foreach ($options as $value => $label) <option value="{{ $value }}">{{ $label }}</option> @endforeach
                </select>
                @error('selectedClass') <span class="nilai-error">{{ $message }}</span> @enderror
            </div>
            <div class="nilai-field">
                <label class="nilai-label" for="nilai-semester">Semester Nilai</label>
                <select id="nilai-semester" class="nilai-select" wire:model="selectedSemester" wire:change="loadClass" @disabled(empty($options))>
                    <option value="">Pilih semester</option>
                    @for ($semester = 1; $semester <= 8; $semester++)
                        <option value="{{ $semester }}">Semester {{ $semester }} ({{ $semester % 2 ? 'Ganjil' : 'Genap' }})</option>
                    @endfor
                    <option value="unknown">Semester belum ditentukan (nilai lama)</option>
                </select>
                @error('selectedSemester') <span class="nilai-error">{{ $message }}</span> @enderror
            </div>
            <div class="nilai-actions">
                @if ($loadedSemester === 'unknown')
                    {{ $this->moveLegacyGradesAction }}
                @endif
                <button type="button" class="nilai-button" wire:click="resetScores" @disabled(! $loadedClass)>Kembalikan Perubahan</button>
                <button type="button" class="nilai-button" wire:click="exportPdf" wire:loading.attr="disabled" wire:target="exportPdf" @disabled(! $loadedClass)>Export / Download PDF</button>
                <button type="button" class="nilai-button primary" wire:click="saveGrades" wire:loading.attr="disabled" wire:target="saveGrades" @disabled(! $loadedClass)>Simpan Nilai</button>
            </div>
        </div>
        @error('scores') <p class="nilai-error">{{ $message }}</p> @enderror
        <section class="nilai-card" aria-labelledby="nilai-praktikum-title">
            <div class="nilai-heading">
                <h2 class="nilai-title" id="nilai-praktikum-title">Nilai Praktikum</h2>
                <span class="nilai-note">Bobot: modul 20% · tugas 20% · UTS 30% · UAS 30%</span>
            </div>
            <p class="nilai-note">Lengkapi keempat nilai untuk setiap mahasiswa yang dinilai. PDF mengikuti nilai yang sedang ditampilkan.</p>
            <p class="nilai-note">Grade: A ≥ 85, B ≥ 80, C ≥ 65, D ≥ 50, E &lt; 50.</p>
            @if ($loadedSemester === 'unknown')
                <p class="nilai-note">Nilai lama dapat diperbarui, tetapi nilai baru harus menggunakan semester 1–8.</p>
            @endif
            <div class="nilai-scroll">
                <table class="nilai-table">
                    <thead><tr><th>Nama</th><th>NIM</th><th>Modul</th><th>Tugas</th><th>UTS</th><th>UAS</th><th>Nilai Akhir</th><th>Grade</th></tr></thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr wire:key="nilai-{{ $row['nim'] }}">
                                <td>{{ $row['name'] }}</td><td>{{ $row['nim'] }}</td>
                                @foreach (['modul' => 'Modul', 'tugas' => 'Tugas', 'uts' => 'UTS', 'uas' => 'UAS'] as $field => $label)
                                    <td>
                                        <input class="nilai-input" type="number" min="0" max="100" step="0.01" wire:model.blur="scores.{{ $row['nim'] }}.{{ $field }}" aria-label="{{ $label }} {{ $row['name'] }}">
                                        @error("scores.{$row['nim']}.{$field}") <span class="nilai-error">{{ $message }}</span> @enderror
                                    </td>
                                @endforeach
                                <td>{{ $row['final'] === null ? '-' : rtrim(rtrim(number_format($row['final'], 2, '.', ''), '0'), '.') }}</td>
                                <td><span class="nilai-badge {{ strtolower($row['grade'] ?? '') }}">{{ $row['grade'] ?? '-' }}</span></td>
                            </tr>
                        @empty
                            <tr><td class="nilai-empty" colspan="8">{{ $loadedClass ? 'Belum ada mahasiswa di kelas ini.' : 'Belum ada kelas yang terhubung ke jadwal praktikum Anda.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <div class="nilai-bottom">
            <section class="nilai-card" aria-labelledby="grafik-nilai-title">
                <h2 class="nilai-title" id="grafik-nilai-title">Grafik Grade Nilai</h2>
                <div class="nilai-bars" role="img" aria-label="Jumlah grade: @foreach ($summary['counts'] as $grade => $count) {{ $grade }} {{ $count }}{{ ! $loop->last ? ',' : '' }} @endforeach">
                    @foreach ($summary['counts'] as $grade => $count)
                        <div class="nilai-bar-item"><span>{{ $count }}</span><div class="nilai-bar {{ strtolower($grade) }}" style="height: {{ $count ? max(4, (int) round($count / $maxCount * 75)) : 3 }}px"></div><strong>{{ $grade }}</strong></div>
                    @endforeach
                </div>
            </section>
            <section class="nilai-card" aria-labelledby="ringkasan-nilai-title">
                <h2 class="nilai-title" id="ringkasan-nilai-title">Ringkasan Kelas</h2>
                <div class="nilai-summary">
                    <div><span class="nilai-summary-label">Rata-rata kelas</span><strong class="nilai-summary-value">{{ $summary['average'] ?? '-' }}</strong></div>
                    <div><span class="nilai-summary-label">Nilai tertinggi</span><strong class="nilai-summary-value">{{ $summary['highest'] ?? '-' }}</strong></div>
                    <div><span class="nilai-summary-label">Nilai terendah</span><strong class="nilai-summary-value">{{ $summary['lowest'] ?? '-' }}</strong></div>
                    <div><span class="nilai-summary-label">Lulus (≥ C)</span><strong class="nilai-summary-value">{{ $summary['passed'] }} dari {{ $summary['graded'] }}</strong></div>
                </div>
                <p class="nilai-note" style="margin-top: 12px">Ringkasan berdasarkan {{ $summary['graded'] }} dari {{ $summary['total'] }} mahasiswa yang nilainya lengkap.</p>
            </section>
        </div>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
