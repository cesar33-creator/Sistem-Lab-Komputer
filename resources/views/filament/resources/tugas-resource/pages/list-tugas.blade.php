<x-filament-panels::page>
    @php
        $counts = $this->taskCounts;
    @endphp

    <style>
        .tugas-wrap { display: flex; flex-direction: column; gap: 16px; }
        .tugas-filters { display: flex; flex-wrap: wrap; gap: 8px; }
        .tugas-filter { display: inline-flex; align-items: center; gap: 6px; min-height: 36px; padding: 0 12px; border: 1px solid #d1d5db; border-radius: 999px; background: #fff; color: #1f2937; font-size: 13px; font-weight: 500; transition: background-color .15s, color .15s, border-color .15s; }
        .tugas-filter:hover { border-color: #971010; }
        .tugas-filter.is-active { border-color: #971010; background: #a50f12; color: #fff; }
        .tugas-list { display: flex; flex-direction: column; gap: 10px; }
        .tugas-card { display: flex; align-items: center; justify-content: space-between; gap: 20px; padding: 14px 16px; border-radius: 11px; background: #fff; box-shadow: 0 1px 2px rgba(15, 23, 42, .16); }
        .tugas-info { min-width: 0; }
        .tugas-course { display: inline-flex; align-items: center; gap: 5px; margin-bottom: 5px; padding: 3px 9px; border-radius: 999px; background: #fee2e2; color: #991b1b; font-size: 11px; line-height: 1.2; }
        .tugas-course.is-submitted { background: #dcfce7; color: #166534; }
        .tugas-title { margin: 0; color: #1f2937; font-size: 13px; font-weight: 700; line-height: 1.45; }
        .tugas-meta { display: flex; align-items: center; gap: 5px; margin-top: 4px; color: #6b7280; font-size: 11px; line-height: 1.4; }
        .tugas-meta.is-submitted { color: #16a34a; }
        .tugas-action { flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; min-height: 36px; padding: 0 14px; border: 1px solid #d1d5db; border-radius: 7px; background: #fff; color: #111827; font-size: 12px; font-weight: 500; text-decoration: none; transition: background-color .15s, border-color .15s; }
        .tugas-action:hover { border-color: #9ca3af; background: #f9fafb; }
        .tugas-action.is-primary { border-color: #a50f12; background: #a50f12; color: #fff; }
        .tugas-action.is-primary:hover { border-color: #8f0d10; background: #8f0d10; }
        .tugas-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .tugas-empty { padding: 32px 20px; border-radius: 11px; background: #fff; color: #6b7280; text-align: center; box-shadow: 0 1px 2px rgba(15, 23, 42, .12); }
        .tugas-modal-backdrop { position: fixed; z-index: 50; inset: 0; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 23, 42, .55); }
        .tugas-modal { width: min(100%, 480px); padding: 24px; border-radius: 12px; background: #fff; box-shadow: 0 20px 50px rgba(15, 23, 42, .25); }
        .tugas-modal.is-preview { width: min(100%, 900px); max-height: 90vh; overflow-y: auto; }
        .tugas-preview { width: 100%; height: 55vh; border: 1px solid #d1d5db; border-radius: 8px; }
        .tugas-modal-title { margin: 0; color: #111827; font-size: 18px; font-weight: 700; }
        .tugas-modal-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .tugas-modal-copy { margin: 6px 0 18px; color: #6b7280; font-size: 13px; }
        .tugas-modal-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 20px; }
        @media (max-width: 600px) {
            .tugas-card { align-items: flex-start; flex-direction: column; gap: 12px; }
            .tugas-action { width: 100%; }
        }
        .dark .tugas-card, .dark .tugas-filter:not(.is-active), .dark .tugas-empty, .dark .tugas-action:not(.is-primary), .dark .tugas-modal { background: #111827; }
        .dark .tugas-title, .dark .tugas-action:not(.is-primary) { color: #f3f4f6; }
        .dark .tugas-filter:not(.is-active), .dark .tugas-action:not(.is-primary) { border-color: #374151; }
        .dark .tugas-empty, .dark .tugas-modal-copy, .dark .tugas-meta { color: #9ca3af; }
    </style>

    <div class="tugas-wrap">
        <nav class="tugas-filters" aria-label="Filter tugas">
            <button type="button" class="tugas-filter {{ $filter === 'all' ? 'is-active' : '' }}" wire:click="setFilter('all')">
                Semua <span>{{ $counts['all'] }}</span>
            </button>
            <button type="button" class="tugas-filter {{ $filter === 'pending' ? 'is-active' : '' }}" wire:click="setFilter('pending')">
                Belum Dikumpul <span>{{ $counts['pending'] }}</span>
            </button>
            <button type="button" class="tugas-filter {{ $filter === 'submitted' ? 'is-active' : '' }}" wire:click="setFilter('submitted')">
                Sudah Dikumpul <span>{{ $counts['submitted'] }}</span>
            </button>
        </nav>

        <div class="tugas-list">
            @forelse ($this->filteredTasks as $task)
                @php
                    $submission = $task->pengumpulanTugas->first();
                    $deadline = $task->deadline->locale('id')->translatedFormat('l, d F Y · H.i');
                @endphp

                <article class="tugas-card">
                    <div class="tugas-info">
                        <span class="tugas-course {{ $submission ? 'is-submitted' : '' }}">
                            @if ($submission)
                                <svg aria-hidden="true" width="13" height="13" viewBox="0 0 20 20" fill="none">
                                    <circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="1.5" />
                                    <path d="m6.5 10 2.2 2.2 4.8-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            @else
                                <svg aria-hidden="true" width="13" height="13" viewBox="0 0 20 20" fill="none">
                                    <circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="1.5" />
                                    <path d="M10 6v4l2.5 1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            @endif
                            {{ $task->mataKuliah?->nama_matkul ?? 'Praktikum' }}
                        </span>
                        <h2 class="tugas-title">{{ $task->judul_tugas }}</h2>
                        <p class="tugas-meta {{ $submission ? 'is-submitted' : '' }}">
                            @if ($submission)
                                <svg aria-hidden="true" width="13" height="13" viewBox="0 0 20 20" fill="none">
                                    <circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="1.5" />
                                    <path d="m6.5 10 2.2 2.2 4.8-5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                Dikumpulkan {{ $submission->tanggal_kumpul->locale('id')->translatedFormat('d F Y · H.i') }}
                                @if ($submission->status_pengumpulan === 'Terlambat')
                                    <span>(Terlambat)</span>
                                @endif
                            @else
                                <svg aria-hidden="true" width="13" height="13" viewBox="0 0 20 20" fill="none">
                                    <circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="1.5" />
                                    <path d="M10 6v4l2.5 1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                Deadline {{ $deadline }}
                            @endif
                        </p>
                    </div>

                    @if (! $task->submission_access)
                        <span class="tugas-meta">Tenggat berakhir. Minta izin kepada dosen untuk mengakses pengumpulan.</span>
                    @elseif ($submission)
                        <div class="tugas-actions">
                            <button type="button" class="tugas-action" wire:click="showSubmission({{ $submission->id }})">
                                Lihat Pengumpulan
                            </button>
                            <button type="button" class="tugas-action" wire:click="editSubmission({{ $task->id }})">
                                Edit
                            </button>
                            {{ ($this->confirmDeleteSubmissionAction)(['submissionId' => $submission->id]) }}
                        </div>
                    @else
                        <button type="button" class="tugas-action is-primary" wire:click="openSubmissionForm({{ $task->id }})">
                            Kumpulkan Tugas
                        </button>
                    @endif
                </article>
            @empty
                <div class="tugas-empty">
                    @if ($counts['all'] === 0)
                        Belum ada tugas praktikum.
                    @else
                        Tidak ada tugas pada filter ini.
                    @endif
                </div>
            @endforelse
        </div>
    </div>

    @if ($selectedTaskId)
        <div class="tugas-modal-backdrop" wire:click.self="closeSubmissionForm" wire:keydown.escape.window="closeSubmissionForm">
            <section class="tugas-modal" role="dialog" aria-modal="true" aria-labelledby="tugas-modal-title">
                <div class="tugas-modal-header">
                    <h2 id="tugas-modal-title" class="tugas-modal-title">{{ $editingSubmission ? 'Edit Pengumpulan' : 'Kumpulkan Tugas' }}</h2>
                    <x-filament::icon-button icon="heroicon-m-x-mark" color="gray" label="Close" aria-label="Close submission form" wire:click="closeSubmissionForm" />
                </div>
                <p class="tugas-modal-copy">{{ $this->selectedTask?->judul_tugas }}</p>

                <form wire:submit="submitTask">
                    {{ $this->submissionForm }}

                    <div class="tugas-modal-actions">
                        <x-filament::button type="button" color="gray" wire:click="closeSubmissionForm">{{ __('filament-panels::resources/pages/edit-record.form.actions.cancel.label') }}</x-filament::button>
                        <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="submitTask">
                            {{ $editingSubmission ? __('filament-panels::resources/pages/edit-record.form.actions.save.label') : __('filament-actions::modal.actions.submit.label') }}
                        </x-filament::button>
                    </div>
                </form>
            </section>
        </div>
    @endif
    @if ($viewingSubmissionId && ($viewingSubmission = $this->viewingSubmission))
        <div class="tugas-modal-backdrop" wire:click.self="closeSubmission" wire:keydown.escape.window="closeSubmission">
            <section class="tugas-modal is-preview" role="dialog" aria-modal="true" aria-labelledby="submission-preview-title">
                <div class="tugas-modal-header">
                    <h2 id="submission-preview-title" class="tugas-modal-title">Hasil Pengumpulan</h2>
                    <x-filament::icon-button icon="heroicon-m-x-mark" color="gray" label="Close" aria-label="Close submission preview" wire:click="closeSubmission" />
                </div>
                <p class="tugas-modal-copy">Dikumpulkan {{ $viewingSubmission->tanggal_kumpul->locale('id')->translatedFormat('d F Y · H.i') }} · {{ $viewingSubmission->status_pengumpulan }}</p>
                @if (strtolower(pathinfo($viewingSubmission->file_tugas, PATHINFO_EXTENSION)) === 'pdf')
                    <iframe class="tugas-preview" title="Pratinjau pengumpulan PDF" src="{{ route('mahasiswa.pengumpulan.preview', $viewingSubmission->id) }}"></iframe>
                    <p class="tugas-modal-copy">Jika pratinjau tidak tersedia di browser, unduh berkas untuk melihatnya.</p>
                @else
                    <p class="tugas-modal-copy">Pratinjau tersedia untuk PDF. Unduh berkas ini untuk melihat isinya.</p>
                @endif
                <div class="tugas-modal-actions">
                    <x-filament::button type="button" color="gray" wire:click="closeSubmission">Close</x-filament::button>
                    <x-filament::button type="button" wire:click="downloadSubmission({{ $viewingSubmission->id }})">Download</x-filament::button>
                </div>
            </section>
        </div>
    @endif
    <x-filament-actions::modals />
</x-filament-panels::page>
