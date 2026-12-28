@php
    $items = $this->dataRekap ?? collect();
    $isSemua = $this->isSemuaPertemuan();
    $labelPertemuan = $this->pertemuanList[$this->pertemuan] ?? ("Pertemuan {$pertemuan}");
    $totalHadir = $items->sum('hadir');
    $totalIzin  = $items->sum('izin');
    $totalSakit = $items->sum('sakit');
    $totalAlpha = $items->sum('alpha');
@endphp

<x-filament-panels::page>
    <style>
        .rekap-card {
            background-color: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 1rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .04);
            padding: 1.25rem;
        }
        .dark .rekap-card {
            background-color: #111827;
            border-color: #1f2937;
        }

        .rekap-select {
            display: block;
            min-width: 12rem;
            padding: .5rem 2rem .5rem .75rem;
            font-size: .875rem;
            border: 1px solid #d1d5db;
            border-radius: .5rem;
            background-color: #fff;
            color: #111827;
        }
        .dark .rekap-select {
            background-color: #1f2937;
            border-color: #374151;
            color: #f9fafb;
        }

        .rekap-btn {
            padding: .5rem 1rem;
            font-size: .875rem;
            font-weight: 500;
            border-radius: .5rem;
            cursor: pointer;
            border: 1px solid #d1d5db;
            background-color: #fff;
            color: #1f2937;
        }
        .dark .rekap-btn {
            background-color: transparent;
            border-color: #374151;
            color: #e5e7eb;
        }
        .rekap-btn:hover {
            background-color: #f9fafb;
        }
        .dark .rekap-btn:hover {
            background-color: #1f2937;
        }
        .rekap-btn-primary {
            background-color: #971010;
            color: #fff;
            border-color: #971010;
            font-weight: 600;
        }
        .rekap-btn-primary:hover {
            background-color: #7f0d0d;
        }

        .rekap-table th {
            padding: .5rem .75rem;
            font-size: .75rem;
            font-weight: 500;
            color: #6b7280;
            border-bottom: 1px solid #e5e7eb;
        }
        .rekap-table td {
            padding: .75rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }
        .rekap-table tr:last-child td { border-bottom: 0; }
        .dark .rekap-table th { border-color: #1f2937; color: #9ca3af; }
        .dark .rekap-table td { border-color: #1f2937; }

        .rekap-badge {
            display: inline-block;
            padding: 2px 10px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 9999px;
        }

        .rekap-progress-wrap {
            position: relative;
            width: 100%;
            min-width: 110px;
            max-width: 160px;
            height: 10px;
            background-color: #e5e7eb;
            border-radius: 9999px;
            overflow: visible;
        }
        .dark .rekap-progress-wrap {
            background-color: #374151;
        }

        .rekap-progress-bar {
            height: 100%;
            border-radius: 9999px;
            transition: width 200ms ease;
        }

        .rekap-progress-bar.is-aman {
            background-color: #16a34a;
        }

        .rekap-progress-bar.is-kurang {
            background-color: #dc2626;
        }

        /* Garis batas ambang 75% */
        .rekap-threshold-line {
            position: absolute;
            left: 75%;
            top: -4px;
            bottom: -4px;
            width: 2px;
            background-color: #111827;
            z-index: 2;
        }
        .dark .rekap-threshold-line {
            background-color: #f9fafb;
        }

        .rekap-badge-ok { background-color: #dcfce7; color: #166534; }
        .rekap-badge-no { background-color: #fee2e2; color: #991b1b; }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            body * {
                visibility: hidden;
            }

            #area-cetak-rekap,
            #area-cetak-rekap * {
                visibility: visible;
            }

            #area-cetak-rekap {
                position: fixed;
                inset: 0;
                z-index: 99999;
                width: 100%;
                height: auto;
                margin: 0 !important;
                padding: 16px !important;
                background-color: #ffffff !important;
                color: #111827 !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
            }

            .rekap-progress-wrap {
                background-color: #e5e7eb !important;
            }

            .rekap-progress-bar.is-aman {
                background-color: #16a34a !important;
            }

            .rekap-progress-bar.is-kurang {
                background-color: #dc2626 !important;
            }

            .rekap-threshold-line {
                background-color: #111827 !important;
            }

            .rekap-badge-ok {
                background-color: #dcfce7 !important;
                color: #166534 !important;
            }

            .rekap-badge-no {
                background-color: #fee2e2 !important;
                color: #991b1b !important;
            }
        }
    </style>

    <div style="display: flex; flex-direction: column; gap: 1.5rem;">

        {{-- Filter & Aksi Rekap --}}
        <div class="rekap-card">
            <div style="display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem;">
                <div style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 1rem;">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Kelas</label>
                        <select wire:model.live="jadwalId"
                                class="rekap-select"
                                style="min-width: 11rem; height: 2.5rem; padding-top: 0; padding-bottom: 0;">
                            @if ($this->kelasList->isEmpty()) <option value="">Belum ada kelas diampu</option> @endif
                            @foreach ($this->kelasList as $id => $nama)
                                <option value="{{ $id }}">{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Pertemuan</label>
                        <select wire:model.live="pertemuan"
                                class="rekap-select"
                                style="min-width: 9.5rem; height: 2.5rem; padding-top: 0; padding-bottom: 0;">
                            @foreach ($this->pertemuanList as $id => $label)
                                <option value="{{ $id }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                    <button type="button"
                            wire:click="exportCsv"
                            class="rekap-btn"
                            style="height: 2.5rem; white-space: nowrap; display: inline-flex; align-items: center;">
                        Export CSV / Excel
                    </button>

                    <button type="button"
                            onclick="window.print()"
                            class="rekap-btn"
                            style="height: 2.5rem; white-space: nowrap; display: inline-flex; align-items: center;">
                        Cetak
                    </button>

                    <button type="button"
                            wire:click="kembaliKeAbsensi"
                            class="rekap-btn rekap-btn-primary"
                            style="height: 2.5rem; white-space: nowrap; display: inline-flex; align-items: center;">
                        Kembali ke Absensi
                    </button>
                </div>
            </div>
        </div>

        {{-- Tabel Rekap Mahasiswa --}}
        <div id="area-cetak-rekap" class="rekap-card" style="margin-top: 1.5rem;">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">
                    @if ($isSemua)
                        Rekap Mahasiswa · Semua Pertemuan
                    @else
                        Rekap Mahasiswa · {{ $labelPertemuan }}
                    @endif
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Hadir {{ $totalHadir }} · Izin {{ $totalIzin }} · Sakit {{ $totalSakit }} · Alpha {{ $totalAlpha }}
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="rekap-table w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>NIM</th>
                            @if (! $isSemua)
                                <th>Status</th>
                            @else
                                <th>Hadir</th>
                                <th>Izin</th>
                                <th>Sakit</th>
                                <th>Alpha</th>
                            @endif
                            <th>Progres</th>
                            <th>Kelayakan Ujian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $row)
                            <tr wire:key="rekap-{{ $row['nim'] }}">
                                <td class="font-medium text-gray-900 dark:text-white">{{ $row['nama_lengkap'] }}</td>
                                <td class="text-gray-700 dark:text-gray-300">{{ $row['nim'] }}</td>

                                @if (! $isSemua)
                                    <td class="font-medium text-gray-800 dark:text-gray-200">{{ $row['status'] }}</td>
                                @else
                                    <td class="text-gray-700 dark:text-gray-300">{{ $row['hadir'] }}</td>
                                    <td class="text-gray-700 dark:text-gray-300">{{ $row['izin'] }}</td>
                                    <td class="text-gray-700 dark:text-gray-300">{{ $row['sakit'] }}</td>
                                    <td class="text-gray-700 dark:text-gray-300">{{ $row['alpha'] }}</td>
                                @endif

                                @php
                                    $persen = (float) $row['progres'];
                                    $persenFormatted = rtrim(rtrim(number_format($persen, 2, '.', ''), '0'), '.');
                                    $memenuhiAmbang = $persen >= 80;
                                    $lebarBar = min(100, max(0, $persen)) . '%';
                                @endphp

                                <td>
                                    @if ($isSemua)
                                        <div style="display: flex; align-items: center; gap: 0.625rem;">
                                            <div class="rekap-progress-wrap" title="Batas minimal kehadiran: 75%">
                                                <div class="rekap-progress-bar {{ $memenuhiAmbang ? 'is-aman' : 'is-kurang' }}"
                                                    @style(['width: ' . $lebarBar])></div>
                                                <span class="rekap-threshold-line" title="Batas 75%"></span>
                                            </div>
                                            <span class="font-semibold text-gray-900 dark:text-white" style="white-space: nowrap;">
                                                {{ $persenFormatted }}%
                                            </span>
                                        </div>
                                    @else
                                        <span class="font-semibold text-gray-900 dark:text-white">
                                            {{ $persenFormatted }}%
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if ($row['layak_ujian'])
                                        <span class="rekap-badge rekap-badge-ok">Layak</span>
                                    @else
                                        <span class="rekap-badge rekap-badge-no">Belum Layak</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-gray-400">
                                    Belum ada data rekap untuk kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-filament-panels::page>