<x-filament-widgets::widget>
    <div class="space-y-6 pb-2 -mt-3">

        {{-- Header Bersih --}}
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 px-1">
            <div>
                <p class="text-sm text-gray-900 dark:text-white">
                    {{ $hariIni }} • Ringkasan Sesi Praktikum Laboratorium Komputer
                </p>
            </div>
            <span class="inline-flex items-center px-4 py-1.5 text-xs text-red-800 dark:text-red-300 bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-900/50 rounded-full shadow-sm">
                {{ $semester }}
            </span>
        </div>

        {{-- 4 Kartu Statistik Atas (Padding lebih longgar dan tidak mepet) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <!-- Sesi Hari Ini -->
            <div class="bg-white dark:bg-gray-900 p-6 sm:p-7 border border-gray-200/80 dark:border-gray-800 shadow-sm flex flex-col justify-between" style="border-radius: 1.25rem;">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">Sesi Hari Ini</p>
                    <h3 class="text-3xl font-extrabold mt-3 text-gray-900 dark:text-white">{{ $totalSesi }}</h3>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-5 pt-3.5 border-t border-gray-100 dark:border-gray-800">
                    di {{ $jumlahRuangAktif }} ruang lab aktif
                </p>
            </div>

            <!-- Sedang Berlangsung -->
            <div class="bg-white dark:bg-gray-900 p-6 sm:p-7 border border-gray-200/80 dark:border-gray-800 shadow-sm flex flex-col justify-between" style="border-radius: 1.25rem;">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-red-600 dark:text-red-400">Sedang Berlangsung</p>
                    <h3 class="text-3xl font-extrabold mt-3 text-red-700 dark:text-red-500" style="color: #b91c1c;">{{ $jumlahBerlangsung }}</h3>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-5 pt-3.5 border-t border-gray-100 dark:border-gray-800 truncate">
                    @if($detailBerlangsung)
                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $detailBerlangsung->mataKuliah->nama_matkul ?? '-' }}</span> · {{ $detailBerlangsung->ruangan->nama_ruangan ?? '-' }}
                    @else
                        Tidak ada sesi aktif
                    @endif
                </p>
            </div>

            <!-- Selesai -->
            <div class="bg-white dark:bg-gray-900 p-6 sm:p-7 border border-gray-200/80 dark:border-gray-800 shadow-sm flex flex-col justify-between" style="border-radius: 1.25rem;">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">Selesai</p>
                    <h3 class="text-3xl font-extrabold mt-3 text-gray-900 dark:text-white">{{ $jumlahSelesai }}</h3>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-5 pt-3.5 border-t border-gray-100 dark:border-gray-800">
                    dari total {{ $totalSesi }} sesi hari ini
                </p>
            </div>

            <!-- Akan Datang -->
            <div class="bg-white dark:bg-gray-900 p-6 sm:p-7 border border-gray-200/80 dark:border-gray-800 shadow-sm flex flex-col justify-between" style="border-radius: 1.25rem;">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Akan Datang</p>
                    <h3 class="text-3xl font-extrabold mt-3 text-gray-900 dark:text-white">{{ $jumlahAkanDatang }}</h3>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-5 pt-3.5 border-t border-gray-100 dark:border-gray-800 truncate">
                    @if($detailAkanDatang)
                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $detailAkanDatang->mataKuliah->nama_matkul ?? '-' }}</span> · {{ \Carbon\Carbon::parse($detailAkanDatang->jam_mulai)->format('H:i') }}
                    @else
                        Tidak ada sesi berikutnya
                    @endif
                </p>
            </div>
        </div>

        {{-- Bagian Bawah: Tabel Jadwal & Status Ruangan --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            {{-- Tabel Sesi Hari Ini --}}
            <div class="lg:col-span-2 bg-white dark:bg-gray-900 border border-gray-200/80 dark:border-gray-800 shadow-sm overflow-hidden" style="border-radius: 1rem;">
                <div class="flex justify-between items-center px-6 py-4 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">Sesi Praktikum Hari Ini</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Daftar Jadwal Seluruh Ruangan Lab</p>
                    </div>
                    <a href="{{ \App\Filament\Resources\JadwalLabResource::getUrl('index') }}"
                        class="text-xs font-semibold text-red-700 dark:text-red-400 hover:underline">
                        Lihat jadwal lengkap →
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="text-[11px] uppercase tracking-wider bg-gray-50/75 dark:bg-gray-800/50 text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-800">
                            <tr>
                                <th class="px-6 py-3 font-semibold">Jam</th>
                                <th class="px-3 py-3 font-semibold">Mata Kuliah</th>
                                <th class="px-3 py-3 font-semibold">Kelas</th>
                                <th class="px-3 py-3 font-semibold">Ruangan</th>
                                <th class="px-3 py-3 font-semibold">Dosen Pengampu</th>
                                <th class="px-3 py-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($sesiHariIni as $sesi)
                            <tr class="transition-colors hover:bg-gray-50/50 dark:hover:bg-gray-800/30 {{ $sesi->status_teks == 'Berlangsung' ? 'bg-red-50/60 dark:bg-red-950/20' : '' }}">
                                <td class="px-6 py-4 font-semibold text-gray-900 dark:text-white whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($sesi->jam_mulai)->format('H:i') }}–{{ \Carbon\Carbon::parse($sesi->jam_selesai)->format('H:i') }}
                                </td>
                                <td class="px-3 py-4 font-semibold text-gray-900 dark:text-white">{{ $sesi->mataKuliah->nama_matkul ?? '-' }}</td>
                                <td class="px-3 py-4 whitespace-nowrap text-gray-500 dark:text-gray-400">{{ $sesi->nama_kelas }}</td>
                                <td class="px-3 py-4 whitespace-nowrap font-medium text-gray-700 dark:text-gray-300">{{ $sesi->ruangan->nama_ruangan ?? '-' }}</td>
                                <td class="px-3 py-4 text-gray-600 dark:text-gray-300">{{ $sesi->dosen->nama_dosen ?? '-' }}</td>
                                <td class="px-3 py-4 whitespace-nowrap">
                                    @if($sesi->status_teks == 'Berlangsung')
                                        <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; font-size: 12px; font-weight: 600; border-radius: 9999px; background-color: #fef2f2; color: #991b1b;">
                                            <span style="width: 6px; height: 6px; border-radius: 9999px; background-color: #b91c1c;"></span>
                                            Berlangsung
                                        </span>
                                    @elseif($sesi->status_teks == 'Selesai')
                                        <span style="display: inline-flex; align-items: center; padding: 4px 12px; font-size: 12px; font-weight: 600; border-radius: 9999px; background-color: #f1f5f9; color: #475569;">
                                            Selesai
                                        </span>
                                    @else
                                        <span style="display: inline-flex; align-items: center; padding: 4px 12px; font-size: 12px; font-weight: 600; border-radius: 9999px; background-color: #fffbeb; color: #92400e;">
                                            Akan datang
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500">
                                    <div class="flex flex-col items-center justify-center space-y-1">
                                        <p class="font-medium">Tidak ada jadwal praktikum untuk hari ini.</p>
                                        <p class="text-xs">Silakan tambahkan data di menu Jadwal Lab.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Status Ruangan (Kanan) --}}
            <div class="bg-white dark:bg-gray-900 border border-gray-200/80 dark:border-gray-800 shadow-sm p-6" style="border-radius: 1rem;">
                <h2 class="text-base font-bold text-gray-900 dark:text-white pb-3 border-b border-gray-100 dark:border-gray-800">
                    Status Ruangan Lab
                </h2>

                <div class="divide-y divide-gray-100 dark:divide-gray-800 mt-2">
                    @forelse($ruangans as $ruang)
                    <div class="py-3.5 first:pt-2 last:pb-0">
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $ruang->nama_ruangan }}</span>
                            @if($ruang->status_teks === 'Terpakai')
                                <span style="display: inline-flex; align-items: center; padding: 2px 10px; font-size: 11px; font-weight: 600; border-radius: 9999px; background-color: #fee2e2; color: #b91c1c;">
                                    Terpakai
                                </span>
                            @else
                                <span style="display: inline-flex; align-items: center; padding: 2px 10px; font-size: 11px; font-weight: 600; border-radius: 9999px; background-color: #d1fae5; color: #047857;">
                                    Kosong
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5 leading-relaxed">{{ $ruang->keterangan }}</p>
                    </div>
                    @empty
                    <p class="text-sm text-gray-400 text-center py-6">Belum ada data ruangan lab.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</x-filament-widgets::widget>