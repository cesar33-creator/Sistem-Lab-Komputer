<x-filament-panels::page>
    <style>
        .tugas-dosen-layout { display: grid; grid-template-columns: minmax(280px, .78fr) minmax(0, 1.32fr); gap: 20px; align-items: start; }
        .tugas-dosen-panel { min-width: 0; padding: 20px; border-radius: 12px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .12); }
        .tugas-dosen-panel-title { margin: 0 0 16px; color: #1f2937; font-size: 16px; font-weight: 700; }
        .tugas-dosen-form { display: flex; flex-direction: column; gap: 14px; }
        .tugas-dosen-field { display: flex; flex-direction: column; gap: 5px; }
        .tugas-dosen-label { color: #4b5563; font-size: 12px; font-weight: 500; }
        .tugas-dosen-input { width: 100%; min-height: 40px; padding: 8px 11px; border: 1px solid #d1d5db; border-radius: 7px; background: #fff; color: #1f2937; font-size: 13px; outline: none; }
        .tugas-dosen-select { appearance: none !important; -webkit-appearance: none !important; padding-right: 36px; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='m5 7.5 5 5 5-5' stroke='%236b7280' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") !important; background-position: right 11px center !important; background-repeat: no-repeat !important; background-size: 16px 16px !important; }
        .tugas-dosen-input:focus { border-color: #a50f12; box-shadow: 0 0 0 2px rgba(165, 15, 18, .12); }
        .tugas-dosen-error { color: #b91c1c; font-size: 12px; }
        .tugas-dosen-submit { display: inline-flex; min-height: 40px; align-items: center; justify-content: center; border: 0; border-radius: 7px; background: #a50f12; color: #fff; font-size: 12px; font-weight: 600; cursor: pointer; transition: background-color .15s; }
        .tugas-dosen-submit:hover { background: #8f0d10; }
        .tugas-dosen-submit:disabled { cursor: wait; opacity: .7; }
        .tugas-dosen-hint { margin: 0; color: #6b7280; font-size: 12px; line-height: 1.5; }
        .tugas-dosen-list { width: 100%; border-collapse: collapse; text-align: left; }
        .tugas-dosen-list th { padding: 0 8px 10px; color: #6b7280; font-size: 11px; font-weight: 500; white-space: nowrap; }
        .tugas-dosen-list td { padding: 11px 8px; border-top: 1px solid #e5e7eb; color: #374151; font-size: 12px; white-space: nowrap; }
        .tugas-dosen-list th:first-child, .tugas-dosen-list td:first-child { padding-left: 0; white-space: normal; }
        .tugas-dosen-list th:last-child, .tugas-dosen-list td:last-child { padding-right: 0; }
        .tugas-dosen-task-title { display: block; color: #1f2937; font-weight: 600; line-height: 1.4; }
        .tugas-dosen-task-class { display: block; margin-top: 2px; color: #6b7280; font-size: 11px; }
        .tugas-dosen-status { display: inline-flex; align-items: center; min-height: 22px; padding: 0 9px; border-radius: 999px; background: #dcfce7; color: #15803d; font-size: 10px; font-weight: 600; }
        .tugas-dosen-status.is-finished { background: #e5e7eb; color: #4b5563; }
        .tugas-dosen-empty { padding: 24px 12px; color: #6b7280; font-size: 13px; text-align: center; }
        .tugas-dosen-table-wrap { overflow-x: auto; }
        .tugas-dosen-actions { display: flex; flex-wrap: wrap; gap: 6px; }
        .tugas-dosen-action { display: inline-flex; align-items: center; justify-content: center; padding: 6px 9px; border: 1px solid #d1d5db; border-radius: 6px; background: #fff; color: #374151; font-size: 11px; font-weight: 600; cursor: pointer; }
        .tugas-dosen-action:hover { background: #f3f4f6; }
        .tugas-dosen-action.is-danger { border-color: #fecaca; color: #b91c1c; }
        .tugas-dosen-overlay { position: fixed; z-index: 50; inset: 0; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 23, 42, .55); }
        .tugas-dosen-dialog { width: min(100%, 560px); max-height: 90vh; overflow-y: auto; padding: 24px; border-radius: 12px; background: #fff; box-shadow: 0 20px 50px rgba(15, 23, 42, .25); }
        .tugas-dosen-dialog.is-wide { width: min(100%, 800px); }
        .tugas-dosen-dialog-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .tugas-dosen-dialog-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 6px; }
        .tugas-dosen-dialog-actions .tugas-dosen-submit { padding: 0 16px; }
        .tugas-dosen-submission-list { min-width: 580px; }
        @media (max-width: 900px) { .tugas-dosen-layout { grid-template-columns: minmax(0, 1fr); } }
        @media (max-width: 560px) {
            .tugas-dosen-panel { padding: 16px; }
            .tugas-dosen-list { min-width: 560px; }
        }
        .dark .tugas-dosen-panel { background: #111827; }
        .dark .tugas-dosen-panel-title, .dark .tugas-dosen-task-title, .dark .tugas-dosen-list td { color: #f3f4f6; }
        .dark .tugas-dosen-input { border-color: #374151; background: #1f2937; color: #f3f4f6; }
        .dark .tugas-dosen-select { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='m5 7.5 5 5 5-5' stroke='%239ca3af' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") !important; }
        .dark .tugas-dosen-list td { border-top-color: #374151; }
        .dark .tugas-dosen-list th, .dark .tugas-dosen-task-class, .dark .tugas-dosen-hint, .dark .tugas-dosen-empty { color: #9ca3af; }
        .dark .tugas-dosen-status.is-finished { background: #374151; color: #d1d5db; }
        .dark .tugas-dosen-dialog, .dark .tugas-dosen-action { background: #111827; color: #f3f4f6; }
        .dark .tugas-dosen-action { border-color: #4b5563; }
        .dark .tugas-dosen-action.is-danger { color: #fca5a5; }
    </style>

    @php
        $scheduleOptions = $this->scheduleOptions;
        $tasks = $this->dosenTasks;
    @endphp

    <div class="tugas-dosen-layout">
        <section class="tugas-dosen-panel" aria-labelledby="tugas-input-title">
            <h2 id="tugas-input-title" class="tugas-dosen-panel-title">Input Tugas</h2>

            <form class="tugas-dosen-form" wire:submit="publishTask">
                <div class="tugas-dosen-field">
                    <label class="tugas-dosen-label" for="judul-tugas">Judul Tugas</label>
                    <input
                        id="judul-tugas"
                        class="tugas-dosen-input"
                        type="text"
                        maxlength="255"
                        placeholder="Contoh: Laporan Modul 5"
                        wire:model="judulTugas"
                        required
                    >
                    @error('judulTugas') <span class="tugas-dosen-error">{{ $message }}</span> @enderror
                </div>

                <div class="tugas-dosen-field">
                    <label class="tugas-dosen-label" for="kelas-tugas">Kelas</label>
                    <select id="kelas-tugas" class="tugas-dosen-input tugas-dosen-select" wire:model="kelasMataKuliah" required>
                        <option value="">Pilih kelas</option>
                        @foreach ($scheduleOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('kelasMataKuliah') <span class="tugas-dosen-error">{{ $message }}</span> @enderror
                    @if (empty($scheduleOptions))
                        <p class="tugas-dosen-hint">Belum ada kelas yang terhubung ke jadwal praktikum Anda.</p>
                    @endif
                </div>

                <div class="tugas-dosen-field">
                    <label class="tugas-dosen-label" for="deadline-tugas">Tenggat Tugas</label>
                    <input
                        id="deadline-tugas"
                        class="tugas-dosen-input"
                        type="date"
                        min="{{ now()->toDateString() }}"
                        wire:model="deadlineTugas"
                        required
                    >
                    @error('deadlineTugas') <span class="tugas-dosen-error">{{ $message }}</span> @enderror
                </div>

                <button class="tugas-dosen-submit" type="submit" wire:loading.attr="disabled" wire:target="publishTask" @disabled(empty($scheduleOptions))>
                    <span wire:loading.remove wire:target="publishTask">Terbitkan Tugas</span>
                    <span wire:loading wire:target="publishTask">Menerbitkan...</span>
                </button>
            </form>
        </section>

        <section class="tugas-dosen-panel" aria-labelledby="daftar-tugas-title">
            <h2 id="daftar-tugas-title" class="tugas-dosen-panel-title">Daftar Tugas</h2>

            <div class="tugas-dosen-table-wrap">
                <table class="tugas-dosen-list">
                    <thead>
                        <tr>
                            <th>Judul Tugas</th>
                            <th>Tenggat</th>
                            <th>Terkumpul</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tasks as $task)
                            @php
                                $submittedCount = (int) $task->collected_count;
                                $studentCount = (int) ($task->kelas?->mahasiswas_count ?? 0);
                                $isFinished = $task->deadline->isPast()
                                    || ($studentCount > 0 && $submittedCount >= $studentCount);
                            @endphp
                            <tr>
                                <td>
                                    <span class="tugas-dosen-task-title">{{ $task->judul_tugas }}</span>
                                    <span class="tugas-dosen-task-class">
                                        {{ $scheduleOptions[$task->id_kelas . ':' . $task->id_matkul] ?? (($task->mataKuliah?->nama_matkul ?? 'Mata Kuliah') . ' · ' . \App\Support\TeachingScheduleLabel::forClass($task->kelas, collect())) }}
                                    </span>
                                </td>
                                <td>{{ $task->deadline->locale('id')->translatedFormat('d M Y') }}</td>
                                <td>{{ $submittedCount }} / {{ $studentCount }}</td>
                                <td>
                                    <span class="tugas-dosen-status {{ $isFinished ? 'is-finished' : '' }}">
                                        {{ $isFinished ? 'Selesai' : 'Aktif' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="tugas-dosen-actions">
                                        <button type="button" class="tugas-dosen-action" wire:click="showSubmissions({{ $task->id }})" aria-label="Lihat pengumpulan {{ $task->judul_tugas }}">Pengumpulan</button>
                                        <button type="button" class="tugas-dosen-action" wire:click="editTask({{ $task->id }})" aria-label="Edit {{ $task->judul_tugas }}">Edit</button>
                                        <button type="button" class="tugas-dosen-action is-danger" wire:click="mountAction('confirmDeleteTask', { taskId: {{ $task->id }} })" aria-label="Hapus {{ $task->judul_tugas }}">Hapus</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="tugas-dosen-empty" colspan="5">
                                    @if (empty($scheduleOptions))
                                        Tugas akan tampil setelah jadwal praktikum ditetapkan untuk akun Anda.
                                    @else
                                        Belum ada tugas yang diterbitkan.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    @if ($editingTaskId && ($editingTask = $this->editingTask))
        <div class="tugas-dosen-overlay" wire:click.self="cancelEditTask" wire:keydown.escape.window="cancelEditTask">
            <section class="tugas-dosen-dialog" role="dialog" aria-modal="true" aria-labelledby="edit-tugas-title">
                <h2 id="edit-tugas-title" class="tugas-dosen-panel-title">Edit Tugas</h2>
                <form class="tugas-dosen-form" wire:submit="updateTask">
                    <div class="tugas-dosen-field">
                        <label class="tugas-dosen-label" for="edit-judul-tugas">Judul Tugas</label>
                        <input id="edit-judul-tugas" class="tugas-dosen-input" type="text" maxlength="255" wire:model="editJudulTugas" required>
                        @error('editJudulTugas') <span class="tugas-dosen-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="tugas-dosen-field">
                        <label class="tugas-dosen-label" for="edit-kelas-tugas">Kelas</label>
                        <select id="edit-kelas-tugas" class="tugas-dosen-input tugas-dosen-select" wire:model="editKelasMataKuliah" required>
                            @if (! array_key_exists($editingTask->id_kelas . ':' . $editingTask->id_matkul, $scheduleOptions))
                                <option value="{{ $editingTask->id_kelas }}:{{ $editingTask->id_matkul }}">{{ $editingTask->mataKuliah?->nama_matkul }} · {{ \App\Support\TeachingScheduleLabel::forClass($editingTask->kelas, collect()) }}</option>
                            @endif
                            @foreach ($scheduleOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="tugas-dosen-hint">Kelas tidak dapat diubah jika sudah ada pengumpulan.</p>
                        @error('editKelasMataKuliah') <span class="tugas-dosen-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="tugas-dosen-field">
                        <label class="tugas-dosen-label" for="edit-deadline-tugas">Tenggat Tugas</label>
                        <input id="edit-deadline-tugas" class="tugas-dosen-input" type="date" wire:model="editDeadlineTugas" required>
                        @error('editDeadlineTugas') <span class="tugas-dosen-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="tugas-dosen-dialog-actions">
                        <x-filament::button type="button" color="gray" wire:click="cancelEditTask">{{ __('filament-panels::resources/pages/edit-record.form.actions.cancel.label') }}</x-filament::button>
                        <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="updateTask">{{ __('filament-panels::resources/pages/edit-record.form.actions.save.label') }}</x-filament::button>
                    </div>
                </form>
            </section>
        </div>
    @endif

    @if ($viewingSubmissionsTaskId && ($viewingTask = $this->viewingTask))
        <div class="tugas-dosen-overlay" wire:click.self="closeSubmissions" x-on:keydown.escape.window="if (!$wire.mountedActions.length) $wire.closeSubmissions()">
            <section class="tugas-dosen-dialog is-wide" role="dialog" aria-modal="true" aria-labelledby="pengumpulan-tugas-title">
                <div class="tugas-dosen-dialog-header">
                    <h2 id="pengumpulan-tugas-title" class="tugas-dosen-panel-title">Pengumpulan: {{ $viewingTask->judul_tugas }}</h2>
                    <x-filament::icon-button icon="heroicon-m-x-mark" color="gray" label="Tutup pengumpulan" aria-label="Tutup pengumpulan" wire:click="closeSubmissions" />
                </div>
                <div class="tugas-dosen-table-wrap">
                    <table class="tugas-dosen-list tugas-dosen-submission-list">
                        <thead><tr><th>Mahasiswa</th><th>NIM</th><th>Waktu Pengumpulan</th><th>Status</th><th>Berkas</th><th>Izin Setelah Tenggat</th></tr></thead>
                        <tbody>
                            @forelse ($viewingTask->pengumpulanTugas as $submission)
                                <tr>
                                    <td>{{ $submission->mahasiswa?->nama_lengkap ?? 'Mahasiswa tidak ditemukan' }}</td>
                                    <td>{{ $submission->nim }}</td>
                                    <td>{{ $submission->tanggal_kumpul->locale('id')->translatedFormat('d M Y · H.i') }}</td>
                                    <td>{{ $submission->status_pengumpulan }}</td>
                                    <td><button type="button" class="tugas-dosen-action" wire:click="downloadDosenSubmission({{ $submission->id }})" aria-label="Unduh pengumpulan {{ $submission->nim }}">Unduh</button></td>
                                    <td>
                                        @if ($submission->mahasiswa && $viewingTask->id_kelas && (string) $submission->mahasiswa->id_kelas === (string) $viewingTask->id_kelas)
                                            @if (in_array($submission->nim, $this->permissionNims, true))
                                                <button type="button" class="tugas-dosen-action is-danger" wire:click="mountAction('revokeSubmissionPermission', { taskId: {{ $viewingTask->id }}, nim: {{ \Illuminate\Support\Js::from((string) $submission->nim) }} })" aria-label="Cabut izin {{ $submission->mahasiswa->nama_lengkap }}">Cabut Izin</button>
                                            @else
                                                <button type="button" class="tugas-dosen-action" wire:click="mountAction('grantSubmissionPermission', { taskId: {{ $viewingTask->id }}, nim: {{ \Illuminate\Support\Js::from((string) $submission->nim) }} })" aria-label="Berikan izin {{ $submission->mahasiswa->nama_lengkap }}">Berikan Izin</button>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="tugas-dosen-empty" colspan="6">Belum ada mahasiswa yang mengumpulkan tugas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <h3 class="tugas-dosen-panel-title" style="margin-top: 20px">Izin Pengumpulan Setelah Tenggat</h3>
                <p class="tugas-dosen-hint">Izin mahasiswa yang belum mengumpulkan berlaku sampai dicabut. Izin untuk pengumpulan yang ada diatur pada daftar di atas.</p>
                <div class="tugas-dosen-table-wrap">
                    <table class="tugas-dosen-list tugas-dosen-submission-list">
                        <thead><tr><th>Mahasiswa</th><th>NIM</th><th>Izin</th><th>Aksi</th></tr></thead>
                        <tbody>
                            @forelse ($this->permissionStudents as $student)
                                <tr>
                                    <td>{{ $student->nama_lengkap }}</td>
                                    <td>{{ $student->nim }}</td>
                                    <td>{{ $student->has_submission_permission ? 'Diberikan' : 'Belum diberikan' }}</td>
                                    <td>
                                        @if ($student->has_submission_permission)
                                            <button type="button" class="tugas-dosen-action is-danger" wire:click="mountAction('revokeSubmissionPermission', { taskId: {{ $viewingTask->id }}, nim: {{ \Illuminate\Support\Js::from((string) $student->nim) }} })" aria-label="Cabut izin {{ $student->nama_lengkap }}">Cabut Izin</button>
                                        @else
                                            <button type="button" class="tugas-dosen-action" wire:click="mountAction('grantSubmissionPermission', { taskId: {{ $viewingTask->id }}, nim: {{ \Illuminate\Support\Js::from((string) $student->nim) }} })" aria-label="Berikan izin {{ $student->nama_lengkap }}">Berikan Izin</button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="tugas-dosen-empty" colspan="4">{{ $viewingTask->id_kelas ? 'Tidak ada mahasiswa yang belum mengumpulkan tugas.' : 'Izin tidak tersedia karena tugas ini belum memiliki kelas.' }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="tugas-dosen-dialog-actions">
                    <button type="button" class="tugas-dosen-action" wire:click="closeSubmissions">Tutup</button>
                </div>
            </section>
        </div>
    @endif
    <x-filament-actions::modals />
</x-filament-panels::page>
