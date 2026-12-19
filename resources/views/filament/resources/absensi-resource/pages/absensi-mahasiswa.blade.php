<x-filament-panels::page>
    @php
        $rekapData       = $this->rekapMahasiswa ?? [];
        $hadirCount      = (int) ($rekapData['hadirCount'] ?? 0);
        $izinCount       = (int) ($rekapData['izinCount'] ?? 0);
        $alfaCount       = (int) ($rekapData['alfaCount'] ?? 0);
        $sakitCount      = (int) ($rekapData['sakitCount'] ?? 0);
        $totalPertemuan  = (int) ($rekapData['totalPertemuan'] ?? 0);
        $rekapMataKuliah = $rekapData['rekapMataKuliah'] ?? [];

        $batasMinimal = 75;
        $batasAman    = 90;

        $cards = [
            ['label' => 'Hadir', 'value' => $hadirCount, 'note' => "dari {$totalPertemuan} pertemuan", 'tone' => 'abs-tone-green'],
            ['label' => 'Izin',  'value' => $izinCount,  'note' => 'Disertai keterangan',              'tone' => 'abs-tone-gray'],
            ['label' => 'Alfa',  'value' => $alfaCount,  'note' => 'Tanpa keterangan',                 'tone' => 'abs-tone-red'],
            ['label' => 'Sakit', 'value' => $sakitCount, 'note' => 'Disertai surat dokter',            'tone' => 'abs-tone-amber'],
        ];
    @endphp

    {{-- Gaya mengikuti Figma: "Mhs - Absensi Praktikum" (node 44:459) --}}
    <style>
        .abs-wrap { display: flex; flex-direction: column; gap: 24px; font-family: 'DM Sans', ui-sans-serif, system-ui, sans-serif; }

        /* Kartu ringkasan */
        .abs-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 24px; }
        @media (max-width: 1024px) { .abs-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 480px)  { .abs-stats { grid-template-columns: minmax(0, 1fr); } }

        .abs-card { display: flex; flex-direction: column; gap: 8px; padding: 20px 24px; background: #fff; border-radius: 12px; box-shadow: 0 1px 1.5px rgba(0, 0, 0, .16); }
        .abs-card-label { font-size: 14px; font-weight: 700; line-height: normal; color: #6b7280; }
        .abs-card-value { font-size: 30px; font-weight: 700; line-height: normal; color: #111827; font-variant-numeric: tabular-nums;}
        .abs-bold       { font-weight: 700; }
        .abs-card-note  { font-size: 14px; font-weight: 500; line-height: normal; }
        .abs-tone-green { color: #16a34a; }
        .abs-tone-gray  { color: #6b7280; }
        .abs-tone-red   { color: #971010; }
        .abs-tone-amber { color: #a85923; }

        /* Tabel */
        .abs-table-box { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(0, 0, 0, .16); overflow: hidden; }
        .abs-table-scroll { overflow-x: auto; }
        .abs-table { width: 100%; min-width: 920px; border-collapse: collapse; table-layout: fixed; text-align: left; }
        .abs-table th,
        .abs-table td { padding: 0 16px 0 20px; font-size: 14px; font-weight: 500; line-height: normal; vertical-align: middle; }
        .abs-table thead tr { background: #f9fafb; height: 48px; }
        .abs-table thead th { color: #6b7280; }
        .abs-table tbody tr { height: 64px; border-top: 1px solid #e5e7eb; }
        .abs-table tbody td { color: #111827; }
        .abs-hadir { color: #16a34a !important; }
        .abs-alfa  { color: #971010 !important; }

        .abs-empty { padding: 32px 20px !important; height: auto; text-align: center; color: #6b7280 !important; }

        /* Progress */
        .abs-progress { display: flex; align-items: center; gap: 12px; }
        .abs-track { position: relative; flex: 0 0 130px; width: 130px; height: 8px; background: #e5e7eb; border-radius: 4px; overflow: hidden; }
        .abs-bar { position: absolute; top: 0; left: 0; height: 8px; border-radius: 4px; transition: width 0.25s ease; }
        .abs-percent { white-space: nowrap; font-variant-numeric: tabular-nums; }

        /* Badge status */
        .abs-badge { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 500; line-height: normal; white-space: nowrap; }
        .abs-badge-aman    { background: #dcfce7; color: #166534; }
        .abs-badge-waspada { background: #fef3c7; color: #a85923; }
        .abs-badge-tidak   { background: #fee2e2; color: #971010; }

        /* Dark mode */
        .dark .abs-card,
        .dark .abs-table-box { background: #111827; }
        .dark .abs-card-value,
        .dark .abs-table tbody td,
        .dark .abs-percent { color: #f3f4f6; }
        .dark .abs-table thead tr { background: #1f2937; }
        .dark .abs-table tbody tr { border-top-color: #1f2937; }
        .dark .abs-track { background: #374151; }
    </style>

    <div class="abs-wrap">
        {{-- Ringkasan --}}
        <div class="abs-stats">
            @foreach ($cards as $card)
                <div class="abs-card">
                    <div class="abs-card-label">{{ $card['label'] }}</div>
                    <div class="abs-card-value">{{ $card['value'] }}</div>
                    <div class="abs-card-note {{ $card['tone'] }}">{{ $card['note'] }}</div>
                </div>
            @endforeach
        </div>

        {{-- Tabel Absensi --}}
        <div class="abs-table-box">
            <div class="abs-table-scroll">
                <table class="abs-table">
                    <colgroup>
                        <col class="w-56">
                        <col class="w-20">
                        <col class="w-20">
                        <col class="w-20">
                        <col class="w-20">
                        <col class="w-56">
                        <col class="w-40">
                    </colgroup>

                    <thead>
                        <tr>
                            <th>Mata Kuliah</th>
                            <th>Hadir</th>
                            <th>Izin</th>
                            <th>Alfa</th>
                            <th>Sakit</th>
                            <th>Progress</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($rekapMataKuliah as $row)
                            @php
                                $hadir    = (int) ($row['hadir'] ?? 0);
                                $izin     = (int) ($row['izin'] ?? 0);
                                $alfa     = (int) ($row['alfa'] ?? 0);
                                $sakit    = (int) ($row['sakit'] ?? 0);
                                $progress = max(0, min(100, (int) ($row['progress'] ?? 0)));

                                if ($progress >= $batasAman) {
                                    $barColor = '#16a34a'; $badgeClass = 'abs-badge-aman';    $statusLabel = 'Aman';
                                } elseif ($progress >= $batasMinimal) {
                                    $barColor = '#d97706'; $badgeClass = 'abs-badge-waspada'; $statusLabel = 'Waspada';
                                } else {
                                    $barColor = '#971010'; $badgeClass = 'abs-badge-tidak';   $statusLabel = 'Tidak Memenuhi';
                                }

                                $barStyle = "width: {$progress}%; background-color: {$barColor};";
                            @endphp

                            <tr>
                                <td>{{ $row['mata_kuliah'] ?? '-' }}</td>
                                <td class="abs-hadir">{{ $hadir }}</td>
                                <td>{{ $izin }}</td>
                                <td class="{{ $alfa > 0 ? 'abs-alfa' : '' }}">{{ $alfa }}</td>
                                <td>{{ $sakit }}</td>
                                <td>
                                    <div class="abs-progress">
                                        <div class="abs-track">
                                            <div class="abs-bar" @style([$barStyle])></div>
                                        </div>
                                        <span class="abs-percent">{{ $progress }}%</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="abs-badge {{ $badgeClass }}">{{ $statusLabel }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="abs-empty">
                                    Belum ada data kehadiran praktikum untuk ditampilkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>