@php
    $resourceClass = static::getResource();
    $canCreateMhs = $resourceClass::canCreate();
    $paginator = $this->paginatedMahasiswa;
    $rows = $paginator->getCollection();
    $totalAll = $this->totalMahasiswa ?? 0;
    $prodiMap = $this->prodiList ?? collect();

    $from = $paginator->firstItem() ?? 0;
    $to = $paginator->lastItem() ?? 0;
    $totalFiltered = $paginator->total();
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
@endphp

<x-filament-panels::page>
    <style>
        .lab-card {
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 1rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .04);
            padding: 1.25rem;
        }
        .dark .lab-card {
            background-color: #111827;
            border-color: #1f2937;
        }

        .lab-input,
        .lab-select {
            height: 2.375rem;
            padding: .375rem .75rem;
            font-size: .8125rem;
            border: 1px solid #d1d5db;
            border-radius: .5rem;
            background-color: #ffffff;
            color: #111827;
        }
        .dark .lab-input,
        .dark .lab-select {
            background-color: #1f2937;
            border-color: #374151;
            color: #f9fafb;
        }

        .lab-btn-primary {
            height: 2.375rem;
            padding: 0 .95rem;
            font-size: .8125rem;
            font-weight: 600;
            border-radius: .5rem;
            border: 1px solid #971010;
            background-color: #971010;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            gap: .375rem;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
        }
        .lab-btn-primary:hover {
            background-color: #7f0d0d;
        }

        .lab-table th {
            padding: .625rem .75rem;
            font-size: .75rem;
            font-weight: 500;
            color: #6b7280;
            border-bottom: 1px solid #e5e7eb;
        }
        .lab-table td {
            padding: .75rem;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: middle;
        }
        .lab-table tr:last-child td { border-bottom: 0; }
        .dark .lab-table th { border-color: #1f2937; color: #9ca3af; }
        .dark .lab-table td { border-color: #1f2937; }

        .mhs-progress-wrap {
            position: relative;
            width: 100%;
            min-width: 100px;
            max-width: 145px;
            height: 9px;
            background-color: #e5e7eb;
            border-radius: 9999px;
            overflow: visible;
        }
        .dark .mhs-progress-wrap {
            background-color: #374151;
        }

        .mhs-progress-bar {
            height: 100%;
            border-radius: 9999px;
            transition: width 200ms ease;
        }

        .mhs-progress-bar.is-aman {
            background-color: #16a34a;
        }

        .mhs-progress-bar.is-kurang {
            background-color: #dc2626;
        }

        .mhs-threshold-line {
            position: absolute;
            left: 75%;
            top: -4px;
            bottom: -4px;
            width: 2px;
            background-color: #111827;
            z-index: 2;
        }
        .dark .mhs-threshold-line {
            background-color: #f9fafb;
        }

        .mhs-pagination-wrap {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-top: 1rem;
            padding-top: .875rem;
            border-top: 1px solid #e5e7eb;
        }
        .dark .mhs-pagination-wrap {
            border-color: #1f2937;
        }

        .mhs-page-btn {
            min-width: 2rem;
            height: 2rem;
            padding: 0 .5rem;
            font-size: .8125rem;
            font-weight: 500;
            border-radius: .375rem;
            border: 1px solid #d1d5db;
            background-color: #ffffff;
            color: #374151;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
        }
        .dark .mhs-page-btn {
            background-color: #1f2937;
            border-color: #374151;
            color: #e5e7eb;
        }
        .mhs-page-btn:hover:not(:disabled):not(.is-active) {
            background-color: #fef2f2;
            border-color: #971010;
            color: #971010;
        }
        .dark .mhs-page-btn:hover:not(:disabled):not(.is-active) {
            background-color: rgba(151, 16, 16, 0.22);
            border-color: #dc2626;
            color: #fca5a5;
        }
        .mhs-page-btn:disabled {
            opacity: .45;
            cursor: not-allowed;
        }
        .mhs-page-btn.is-active {
            background-color: #971010;
            border-color: #971010;
            color: #ffffff;
            font-weight: 600;
        }
        .mhs-page-btn.is-active:hover {
            background-color: #7f0d0d;
            border-color: #7f0d0d;
            color: #ffffff;
        }
    </style>

    <div style="display: flex; flex-direction: column; gap: 1.25rem;">

        {{-- Ringkasan + Filter --}}
        <div style="display: flex; flex-wrap: wrap; align-items: stretch; gap: 1.25rem;">
            <div class="lab-card" style="min-width: 12rem; display: flex; flex-direction: column; justify-content: center;">
                <span class="text-xs text-gray-500 dark:text-gray-400">Total Mahasiswa</span>
                <span class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ $totalAll }}</span>
                <span class="text-xs text-gray-400 mt-1">Mahasiswa terdaftar</span>
            </div>

            <div class="lab-card" style="flex: 1 1 28rem; display: flex; align-items: center;">
                <div style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 1rem; width: 100%;">
                    <div style="flex: 1 1 12rem;">
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Cari Mahasiswa</label>
                        <input type="text"
                               wire:model.live.debounce.300ms="search"
                               placeholder="Cari nama atau NIM"
                               class="lab-input"
                               style="width: 100%;">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Program Studi</label>
                        <select wire:model.live="prodiId" class="lab-select" style="min-width: 11.5rem;">
                            <option value="">Semua program studi</option>
                            @foreach ($prodiMap as $idProdi => $namaProdi)
                                <option value="{{ $idProdi }}">{{ $namaProdi }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Angkatan</label>
                        <select wire:model.live="angkatan" class="lab-select" style="min-width: 7.5rem;">
                            <option value="">Semua</option>
                            @foreach ($this->angkatanList as $itemAngkatan)
                                <option value="{{ $itemAngkatan }}">{{ $itemAngkatan }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Urutan</label>
                        <select wire:model.live="sortBy" class="lab-select" style="min-width: 8rem;">
                            <option value="nama_asc">Nama (A–Z)</option>
                            <option value="nama_desc">Nama (Z–A)</option>
                            <option value="nim_asc">NIM (Asc)</option>
                            <option value="nim_desc">NIM (Desc)</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- Daftar Mahasiswa --}}
        <div class="lab-card" style="margin-top: 1.25rem;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-bottom: .875rem;">
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Daftar Mahasiswa</h2>

                @if ($canCreateMhs)
                    <a href="{{ $resourceClass::getUrl('create') }}" class="lab-btn-primary">
                        + Tambah Mahasiswa
                    </a>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="lab-table w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Program Studi</th>
                            <th>Angkatan</th>
                            <th>Kehadiran</th>
                            <th>Nilai</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $mhs)
                            @php
                                $namaProdiTampil = optional($mhs->programStudi)->nama_prodi
                                    ?? optional($mhs->prodi)->nama_prodi
                                    ?? ($prodiMap[$mhs->id_prodi ?? null] ?? '-');
                                $hadirPersen = min(100, max(0, (float) ($mhs->kehadiran_persen ?? 0)));
                                $hadirFormatted = rtrim(rtrim(number_format($hadirPersen, 2, '.', ''), '0'), '.');
                                $memenuhiAmbang = $hadirPersen >= 75;
                                $lebarBar = $hadirPersen . '%';
                                $canEditMhs = $resourceClass::canEdit($mhs);
                                $canDeleteMhs = $resourceClass::canDelete($mhs);
                            @endphp
                            <tr wire:key="mhs-row-{{ $mhs->getKey() }}">
                                <td>
                                    <div class="font-semibold text-gray-900 dark:text-white">{{ $mhs->nama_lengkap ?? '-' }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">NIM {{ $mhs->nim }}</div>
                                </td>
                                <td class="text-gray-700 dark:text-gray-300">{{ $namaProdiTampil }}</td>
                                <td class="text-gray-700 dark:text-gray-300">{{ $mhs->angkatan ?? '-' }}</td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: .625rem;">
                                        <div class="mhs-progress-wrap" title="Batas minimal kehadiran: 75%">
                                            <div class="mhs-progress-bar {{ $memenuhiAmbang ? 'is-aman' : 'is-kurang' }}"
                                                @style(['width: ' . $lebarBar])></div>
                                            <span class="mhs-threshold-line" title="Batas 75%"></span>
                                        </div>
                                        <span class="font-semibold text-gray-900 dark:text-white" style="white-space: nowrap;">
                                            {{ $hadirFormatted }}%
                                        </span>
                                    </div>
                                </td>
                                <td class="font-medium text-gray-900 dark:text-white">{{ $mhs->nilai_tampil ?? '-' }}</td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; align-items: center; gap: .75rem;">
                                        @if ($canEditMhs)
                                            <x-filament::link
                                                :href="$this->getEditUrl($mhs)"
                                                icon="heroicon-m-pencil-square"
                                                size="sm"
                                            >
                                                Edit
                                            </x-filament::link>
                                        @endif

                                        @if ($canDeleteMhs)
                                            <x-filament::link
                                                tag="button"
                                                type="button"
                                                color="danger"
                                                icon="heroicon-m-trash"
                                                size="sm"
                                                wire:click="hapusRecord('{{ $mhs->getKey() }}')"
                                                wire:confirm="Hapus data {{ $mhs->nama_lengkap }}?"
                                            >
                                                Delete
                                            </x-filament::link>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-gray-400">
                                    Belum ada data mahasiswa.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer Info & Tombol Halaman --}}
            <div class="mhs-pagination-wrap">
                <div class="text-xs text-gray-500 dark:text-gray-400">
                    @if ($totalFiltered > 0)
                        Menampilkan {{ $from }}–{{ $to }} dari {{ $totalFiltered }} mahasiswa
                    @else
                        Menampilkan 0 dari 0 mahasiswa
                    @endif
                </div>

                @if ($totalFiltered > 0)
                    <div style="display: inline-flex; align-items: center; gap: .25rem;">
                        <button type="button"
                                wire:click="halamanSebelumnya"
                                @disabled($currentPage <= 1)
                                class="mhs-page-btn"
                                aria-label="Halaman sebelumnya">
                            &lt;
                        </button>

                        @for ($i = 1; $i <= $lastPage; $i++)
                            <button type="button"
                                    wire:click="pindahHalaman({{ $i }})"
                                    class="mhs-page-btn {{ $i === $currentPage ? 'is-active' : '' }}">
                                {{ $i }}
                            </button>
                        @endfor

                        <button type="button"
                                wire:click="halamanBerikutnya"
                                @disabled($currentPage >= $lastPage)
                                class="mhs-page-btn"
                                aria-label="Halaman berikutnya">
                            &gt;
                        </button>
                    </div>
                @endif
            </div>
        </div>

    </div>
</x-filament-panels::page>