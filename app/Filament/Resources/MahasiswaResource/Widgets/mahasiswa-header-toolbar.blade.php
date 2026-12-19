<x-filament-widgets::widget>
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-center">

        <!-- Kotak Statistik (Lebar 4 Kolom di Kiri) -->
        <div class="xl:col-span-4 bg-white dark:bg-gray-900 p-5 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800">
            <span class="text-xs font-medium text-gray-500 uppercase tracking-wider">Total Mahasiswa</span>
            <div class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ $totalMahasiswa }}</div>
            <span class="text-xs text-gray-400 mt-1 block">Angkatan 2022–2025</span>
        </div>

        <!-- Area Filter & Pencarian (Lebar 8 Kolom di Kanan) -->
        <div class="xl:col-span-8 bg-white dark:bg-gray-900 p-4 rounded-xl shadow-sm border border-gray-200 dark:border-gray-800 flex flex-wrap md:flex-nowrap gap-3 items-center justify-between">

            <!-- Input Cari -->
            <div class="w-full md:w-5/12">
                <label class="block text-xs font-medium text-gray-500 mb-1">Cari Mahasiswa</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                        <x-heroicon-m-magnifying-glass class="w-4 h-4" />
                    </span>
                    <input type="text" placeholder="Cari nama atau NIM..." class="w-full text-sm pl-9 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 focus:ring-red-500 focus:border-red-500">
                </div>
            </div>

            <!-- Select Program Studi -->
            <div class="w-full md:w-4/12">
                <label class="block text-xs font-medium text-gray-500 mb-1">Program Studi</label>
                <select class="w-full text-sm rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 focus:ring-red-500 focus:border-red-500">
                    <option>Semua program studi</option>
                    <option>Teknik Informatika</option>
                    <option>Sistem Informasi</option>
                </select>
            </div>

            <!-- Select Angkatan -->
            <div class="w-full md:w-3/12">
                <label class="block text-xs font-medium text-gray-500 mb-1">Angkatan</label>
                <select class="w-full text-sm rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 focus:ring-red-500 focus:border-red-500">
                    <option>Semua</option>
                    <option>2025</option>
                    <option>2024</option>
                    <option>2023</option>
                    <option>2022</option>
                </select>
            </div>

        </div>

    </div>
</x-filament-widgets::widget>