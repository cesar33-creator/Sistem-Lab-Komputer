@php
    $rekap = $this->rekap ?? ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpha' => 0];
    $opsiStatus = ['Hadir', 'Izin', 'Sakit', 'Alpha'];
@endphp

<x-filament-panels::page>
    <style>
        .absensi-card {
            background-color: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 1rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .04);
            padding: 1.25rem;
        }
        .dark .absensi-card {
            background-color: #111827;
            border-color: #1f2937;
        }

        .absensi-select {
            display: block;
            min-width: 12rem;
            padding: .5rem 2rem .5rem .75rem;
            font-size: .875rem;
            border: 1px solid #d1d5db;
            border-radius: .5rem;
            background-color: #fff;
            color: #111827;
        }
        .dark .absensi-select {
            background-color: #1f2937;
            border-color: #374151;
            color: #f9fafb;
        }

        .absensi-btn {
            padding: .5rem 1rem;
            font-size: .875rem;
            font-weight: 500;
            border-radius: .5rem;
            cursor: pointer;
            border: 1px solid #d1d5db;
            background-color: #fff;
            color: #1f2937;
        }
        .dark .absensi-btn {
            background-color: transparent;
            border-color: #374151;
            color: #e5e7eb;
        }
        .absensi-btn-soft { background-color: #fee2e2; color: #991b1b; border-color: #fecaca; }
        .absensi-btn-primary { background-color: #971010; color: #fff; border-color: #971010; font-weight: 600; }

        .absensi-table th {
            padding: .5rem 0;
            font-size: .75rem;
            font-weight: 500;
            color: #6b7280;
            border-bottom: 1px solid #e5e7eb;
        }
        .absensi-table td {
            padding: .75rem 0;
            border-bottom: 1px solid #f3f4f6;
        }
        .absensi-table tr:last-child td { border-bottom: 0; }
        .dark .absensi-table th { border-color: #1f2937; color: #9ca3af; }
        .dark .absensi-table td { border-color: #1f2937; }

        .absensi-pill {
            padding: 4px 14px;
            font-size: 12px;
            font-weight: 400;
            border-radius: 9999px;
            cursor: pointer;
            transition: all 150ms ease;
            background-color: transparent;
            color: #6b7280;
            border: 1px solid #d1d5db;
        }
        .dark .absensi-pill { border-color: #374151; color: #9ca3af; }
        .absensi-pill:hover { background-color: #f9fafb; }
        .dark .absensi-pill:hover { background-color: #1f2937; }

        .absensi-pill.is-aktif { font-weight: 600; }
        .absensi-pill-hadir.is-aktif { background-color: #dcfce7; color: #166534; border-color: #16a34a; }
        .absensi-pill-izin.is-aktif  { background-color: #dbeafe; color: #1e40af; border-color: #3b82f6; }
        .absensi-pill-sakit.is-aktif { background-color: #fef3c7; color: #92400e; border-color: #f59e0b; }
        .absensi-pill-alpha.is-aktif { background-color: #fee2e2; color: #991b1b; border-color: #dc2626; }
    </style>

    <div style="display: flex; flex-direction: column; gap: 1rem;">

        {{-- Toolbar --}}
        <div class="absensi-card">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-wrap gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Kelas</label>
                        <select wire:model.live="jadwalId" class="absensi-select" style="min-width: 15rem;">
                            @if ($this->kelasList->isEmpty()) <option value="">Belum ada kelas diampu</option> @endif
                            @foreach ($this->kelasList as $id => $nama)
                                <option value="{{ $id }}">{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Pertemuan</label>
                        <select wire:model.live="pertemuan" class="absensi-select" style="min-width: 10rem;">
                            @if ($this->pertemuanList->isEmpty()) <option value="">Belum ada pertemuan</option> @endif
                            @foreach ($this->pertemuanList as $id => $label)
                                <option value="{{ $id }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" wire:click="semuaHadir" class="absensi-btn absensi-btn-soft" @disabled(! $pertemuan)>
                        Semua Hadir
                    </button>
                    <button type="button" wire:click="rekap" class="absensi-btn" @disabled(! $jadwalId)>
                        Rekap
                    </button>
                    <button type="button" wire:click="simpan" class="absensi-btn absensi-btn-primary" @disabled(! $pertemuan)>
                        Simpan Absensi
                    </button>
                </div>
            </div>
        </div>

        @if ($jadwalId && $this->pertemuanList->isEmpty())
            <p class="text-sm text-gray-500">Belum ada pertemuan untuk jadwal ini. Tambahkan pertemuan melalui menu Pertemuan terlebih dahulu.</p>
        @endif

        {{-- Daftar Mahasiswa --}}
        <div class="absensi-card" style="margin-top: 1rem;">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Daftar Mahasiswa</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Hadir {{ $rekap['Hadir'] ?? 0 }} · Izin {{ $rekap['Izin'] ?? 0 }} ·
                    Sakit {{ $rekap['Sakit'] ?? 0 }} · Alpha {{ $rekap['Alpha'] ?? 0 }}
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="absensi-table w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th style="width: 40%;">Nama</th>
                            <th style="width: 20%;">NIM</th>
                            <th>Kehadiran {{ $this->pertemuanList[$pertemuan] ?? '' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->mahasiswaList as $mhs)
                            @php $statusAktif = $status[$mhs->nim] ?? null; @endphp
                            <tr wire:key="mhs-{{ $mhs->nim }}">
                                <td class="font-medium text-gray-900 dark:text-white">
                                    {{ $mhs->nama_lengkap ?? $mhs->nama ?? '-' }}
                                </td>
                                <td class="text-gray-700 dark:text-gray-300">{{ $mhs->nim }}</td>
                                <td>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($opsiStatus as $opsi)
                                            <button type="button"
                                                    wire:click="setStatus('{{ $mhs->nim }}', '{{ $opsi }}')" @disabled(! $pertemuan)
                                                    @class([
                                                        'absensi-pill',
                                                        'absensi-pill-' . strtolower($opsi),
                                                        'is-aktif' => $statusAktif === $opsi,
                                                    ])>
                                                {{ $opsi }}
                                            </button>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-10 text-center text-gray-400">
                                    Belum ada mahasiswa di kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-filament-panels::page>