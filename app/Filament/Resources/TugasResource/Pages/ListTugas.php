<?php

namespace App\Filament\Resources\TugasResource\Pages;

use App\Filament\Resources\TugasResource;
use App\Filament\Resources\TugasResource\Pages\Concerns\ManagesIzinPengumpulanTugas;
use App\Models\IzinPengumpulanTugas;
use App\Models\JadwalLab;
use App\Models\Mahasiswa;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use App\Services\StudentSubmissionAccess;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use RuntimeException;

class ListTugas extends ListRecords
{
    use ManagesIzinPengumpulanTugas;
    use WithFileUploads;

    protected static string $resource = TugasResource::class;

    protected static string $view = 'filament.resources.tugas-resource.pages.list-tugas';

    public string $filter = 'all';

    public string $judulTugas = '';

    public ?string $kelasMataKuliah = null;

    public ?string $deadlineTugas = null;

    public ?int $editingTaskId = null;

    public string $editJudulTugas = '';

    public ?string $editKelasMataKuliah = null;

    public ?string $editDeadlineTugas = null;

    public ?int $viewingSubmissionsTaskId = null;

    public ?int $selectedTaskId = null;

    public ?int $viewingSubmissionId = null;

    public bool $editingSubmission = false;

    public ?array $submissionData = [];

    protected function getForms(): array
    {
        return [...parent::getForms(), 'submissionForm'];
    }

    public function submissionForm(Form $form): Form
    {
        return $form
            ->schema([
                FileUpload::make('file')
                    ->label('Pilih file tugas')
                    ->required()
                    ->disk('local')
                    ->visibility('private')
                    ->storeFiles(false)
                    ->previewable(false)
                    ->maxSize(10240)
                    ->getUploadedFileUsing(function (string $file): array {
                        abort_unless($this->selectedTaskId && $this->editingSubmission, 404);
                        $task = $this->findTaskForCurrentStudent($this->selectedTaskId);
                        $this->authorizeStudentSubmissionAccess($task);
                        $submission = $task->pengumpulanTugas()->where('nim', $this->currentStudentNim())->first();
                        abort_unless($submission && $submission->file_tugas === $file && Storage::disk('local')->exists($file), 404);

                        return [
                            'name' => basename($file),
                            'size' => Storage::disk('local')->size($file),
                            'type' => Storage::disk('local')->mimeType($file),
                            'url' => null,
                        ];
                    })
                    ->helperText('PDF, Office, atau arsip ZIP/RAR. Maksimal 10 MB.'),
            ])
            ->statePath('submissionData');
    }

    public function getView(): string
    {
        return $this->isMahasiswaPanel()
            ? 'filament.resources.tugas-resource.pages.list-tugas'
            : 'filament.resources.tugas-resource.pages.list-tugas-dosen';
    }

    public function isMahasiswaPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'mahasiswa';
    }

    public function getTitle(): string
    {
        return $this->isMahasiswaPanel() ? 'Tugas Praktikum' : 'Tugas';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'mahasiswa' => new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Pilih filter untuk melihat tugas yang belum atau sudah dikumpul</span>'),
            'dosen' => new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Terbitkan tugas laporan modul dan pantau pengumpulannya</span>'),
            default => null,
        };
    }

    public function getTasksProperty()
    {
        $nim = Auth::guard('mahasiswa')->user()?->getAuthIdentifier();

        if (! $nim) {
            return collect();
        }

        $kelasId = Auth::guard('mahasiswa')->user()?->id_kelas;

        $tasks = Tugas::query()
            ->where(function (Builder $query) use ($kelasId): void {
                if ($kelasId) {
                    $query->where('id_kelas', $kelasId)
                        ->orWhereNull('id_kelas');

                    return;
                }

                $query->whereNull('id_kelas');
            })
            ->with([
                'mataKuliah',
                'pengumpulanTugas' => fn ($query) => $query
                    ->where('nim', $nim)
                    ->latest('tanggal_kumpul'),
            ])
            ->orderBy('deadline')
            ->get();

        $allowedTaskIds = IzinPengumpulanTugas::query()
            ->where('nim', $nim)
            ->whereIn('id_tugas', $tasks->modelKeys())
            ->pluck('id_tugas')
            ->all();

        return $tasks->each(fn (Tugas $task) => $task->setAttribute(
            'submission_access',
            ! now()->greaterThan($task->deadline) || in_array($task->id, $allowedTaskIds)
        ));
    }

    public function getDosenSchedulesProperty()
    {
        $nidn = Auth::guard('dosen')->user()?->getAuthIdentifier();

        if (! $nidn) {
            return collect();
        }

        return JadwalLab::query()
            ->with(['kelas', 'mataKuliah'])
            ->where('nidn_dosen', $nidn)
            ->get()
            ->unique(fn (JadwalLab $schedule): string => "{$schedule->id_kelas}:{$schedule->id_matkul}")
            ->values();
    }

    public function getScheduleOptionsProperty(): array
    {
        return $this->dosenSchedules
            ->mapWithKeys(fn (JadwalLab $schedule): array => [
                "{$schedule->id_kelas}:{$schedule->id_matkul}" => trim(
                    ($schedule->mataKuliah?->nama_matkul ?? 'Mata Kuliah').' · '.
                    ($schedule->kelas?->nama_kelas ?? $schedule->nama_kelas)
                ),
            ])
            ->all();
    }

    public function getDosenTasksProperty()
    {
        $nidn = Auth::guard('dosen')->user()?->getAuthIdentifier();

        if (! $nidn) {
            return collect();
        }

        return Tugas::query()
            ->where('nidn_dosen', $nidn)
            ->with(['kelas' => fn ($query) => $query->withCount('mahasiswas'), 'mataKuliah'])
            ->withCount([
                'pengumpulanTugas as collected_count' => fn (Builder $query) => $query
                    ->whereIn('nim', Mahasiswa::query()
                        ->select('nim')
                        ->whereColumn('id_kelas', 'tugas.id_kelas')),
            ])
            ->orderByDesc('created_at')
            ->get();
    }

    public function publishTask(): void
    {
        $validated = $this->validate([
            'judulTugas' => ['required', 'string', 'max:255'],
            'kelasMataKuliah' => ['required', 'string'],
            'deadlineTugas' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'judulTugas.required' => 'Judul tugas wajib diisi.',
            'kelasMataKuliah.required' => 'Pilih kelas yang akan diberi tugas.',
            'deadlineTugas.required' => 'Tenggat tugas wajib diisi.',
            'deadlineTugas.after_or_equal' => 'Tenggat tugas tidak boleh sebelum hari ini.',
        ]);

        if (! preg_match('/^(\d+):(\d+)$/', $validated['kelasMataKuliah'], $matches)) {
            abort(422, 'Kelas tugas tidak valid.');
        }

        $kelasId = (int) $matches[1];
        $mataKuliahId = (int) $matches[2];
        $nidn = Auth::guard('dosen')->user()?->getAuthIdentifier();

        abort_unless($nidn, 403);

        $scheduleExists = JadwalLab::query()
            ->where('nidn_dosen', $nidn)
            ->where('id_kelas', $kelasId)
            ->where('id_matkul', $mataKuliahId)
            ->exists();

        abort_unless($scheduleExists, 403);

        Tugas::query()->create([
            'id_kelas' => $kelasId,
            'id_matkul' => $mataKuliahId,
            'nidn_dosen' => $nidn,
            'judul_tugas' => $validated['judulTugas'],
            'deadline' => Carbon::parse($validated['deadlineTugas'])->endOfDay(),
        ]);

        $this->judulTugas = '';
        $this->kelasMataKuliah = null;
        $this->deadlineTugas = null;

        Notification::make()
            ->title('Tugas berhasil diterbitkan')
            ->success()
            ->send();
    }

    protected function findDosenTask(int $taskId): Tugas
    {
        $nidn = Auth::guard('dosen')->user()?->getAuthIdentifier();

        abort_unless(Filament::getCurrentPanel()?->getId() === 'dosen' && $nidn, 403);

        $task = Tugas::query()->where('nidn_dosen', $nidn)->find($taskId);

        abort_unless($task, 404);

        return $task;
    }

    public function editTask(int $taskId): void
    {
        $task = $this->findDosenTask($taskId);

        $this->resetValidation();
        $this->editingTaskId = $task->id;
        $this->editJudulTugas = $task->judul_tugas;
        $this->editKelasMataKuliah = "{$task->id_kelas}:{$task->id_matkul}";
        $this->editDeadlineTugas = $task->deadline->toDateString();
    }

    public function cancelEditTask(): void
    {
        $this->reset('editingTaskId', 'editJudulTugas', 'editKelasMataKuliah', 'editDeadlineTugas');
        $this->resetValidation();
    }

    public function getEditingTaskProperty(): ?Tugas
    {
        return $this->editingTaskId
            ? $this->findDosenTask($this->editingTaskId)->load(['kelas', 'mataKuliah'])
            : null;
    }

    public function updateTask(): void
    {
        abort_unless($this->editingTaskId, 404);
        $task = $this->findDosenTask($this->editingTaskId);
        $validated = $this->validate([
            'editJudulTugas' => ['required', 'string', 'max:255'],
            'editKelasMataKuliah' => ['required', 'regex:/^\d+:\d+$/'],
            'editDeadlineTugas' => ['required', 'date_format:Y-m-d'],
        ], [
            'editJudulTugas.required' => 'Judul tugas wajib diisi.',
            'editKelasMataKuliah.required' => 'Pilih kelas yang akan diberi tugas.',
            'editDeadlineTugas.required' => 'Tenggat tugas wajib diisi.',
        ]);

        [$kelasId, $mataKuliahId] = array_map('intval', explode(':', $validated['editKelasMataKuliah']));
        $assignmentChanged = $kelasId !== (int) $task->id_kelas || $mataKuliahId !== (int) $task->id_matkul;
        $deadlineChanged = $validated['editDeadlineTugas'] !== $task->deadline->toDateString();

        if ($deadlineChanged && Carbon::parse($validated['editDeadlineTugas'])->isBefore(today())) {
            throw ValidationException::withMessages(['editDeadlineTugas' => 'Tenggat baru tidak boleh sebelum hari ini.']);
        }

        if ($assignmentChanged) {
            $scheduleExists = JadwalLab::query()
                ->where('nidn_dosen', Auth::guard('dosen')->id())
                ->where('id_kelas', $kelasId)
                ->where('id_matkul', $mataKuliahId)
                ->exists();

            if (! $scheduleExists) {
                throw ValidationException::withMessages(['editKelasMataKuliah' => 'Kelas tidak tersedia dalam jadwal Anda.']);
            }

            if ($task->pengumpulanTugas()->exists()) {
                throw ValidationException::withMessages(['editKelasMataKuliah' => 'Kelas tidak dapat diubah karena sudah ada pengumpulan.']);
            }
        }

        $deadline = $deadlineChanged ? Carbon::parse($validated['editDeadlineTugas'])->endOfDay() : $task->deadline;

        DB::transaction(function () use ($task, $validated, $kelasId, $mataKuliahId, $deadline, $deadlineChanged, $assignmentChanged): void {
            $task = Tugas::query()->where('nidn_dosen', Auth::guard('dosen')->id())->lockForUpdate()->findOrFail($task->id);
            if ($assignmentChanged && $task->pengumpulanTugas()->exists()) {
                throw ValidationException::withMessages(['editKelasMataKuliah' => 'Kelas tidak dapat diubah karena sudah ada pengumpulan.']);
            }
            $task->update([
                'judul_tugas' => $validated['editJudulTugas'],
                'id_kelas' => $kelasId,
                'id_matkul' => $mataKuliahId,
                'deadline' => $deadline,
            ]);

            if ($deadlineChanged) {
                $task->pengumpulanTugas()->where('tanggal_kumpul', '<=', $deadline)->update(['status_pengumpulan' => 'Tepat Waktu']);
                $task->pengumpulanTugas()->where('tanggal_kumpul', '>', $deadline)->update(['status_pengumpulan' => 'Terlambat']);
            }

            if ($assignmentChanged) {
                IzinPengumpulanTugas::query()->where('id_tugas', $task->id)->delete();
            }
        });

        $this->cancelEditTask();
        Notification::make()->title('Tugas berhasil diperbarui')->success()->send();
    }

    public function showSubmissions(int $taskId): void
    {
        $this->findDosenTask($taskId);
        $this->viewingSubmissionsTaskId = $taskId;
    }

    public function closeSubmissions(): void
    {
        $this->viewingSubmissionsTaskId = null;
    }

    public function getViewingTaskProperty(): ?Tugas
    {
        if (! $this->viewingSubmissionsTaskId) {
            return null;
        }

        return $this->findDosenTask($this->viewingSubmissionsTaskId)->load([
            'pengumpulanTugas' => fn ($query) => $query->with('mahasiswa')->latest('tanggal_kumpul'),
        ]);
    }

    public function downloadDosenSubmission(int $submissionId)
    {
        abort_unless($this->viewingSubmissionsTaskId, 404);
        $task = $this->findDosenTask($this->viewingSubmissionsTaskId);
        $submission = $task->pengumpulanTugas()->find($submissionId);

        abort_unless($submission && Storage::disk('local')->exists($submission->file_tugas), 404);

        return Storage::disk('local')->download($submission->file_tugas);
    }

    public function confirmDeleteTaskAction(): Action
    {
        return Action::make('confirmDeleteTask')
            ->label(__('filament-actions::delete.single.label'))
            ->color('danger')
            ->icon('heroicon-o-trash')
            ->requiresConfirmation()
            ->modalHeading(__('filament-actions::delete.single.modal.heading', ['label' => 'Tugas']))
            ->modalDescription('Deleting this task will also delete all student submissions and files. This action cannot be undone.')
            ->modalSubmitActionLabel(__('filament-actions::delete.single.modal.actions.delete.label'))
            ->modalCancelActionLabel(__('filament-actions::modal.actions.cancel.label'))
            ->action(function (array $arguments): void {
                $taskId = filter_var($arguments['taskId'] ?? null, FILTER_VALIDATE_INT);

                abort_unless($taskId !== false && $taskId > 0, 404);

                $this->deleteTask($taskId);
            });
    }

    protected function deleteTask(int $taskId): void
    {
        $task = $this->findDosenTask($taskId);
        $filePaths = $task->pengumpulanTugas()->pluck('file_tugas')->filter()->unique()->values()->all();

        DB::transaction(function () use ($task): void {
            $task->pengumpulanTugas()->delete();
            $task->delete();
        });

        $failedFiles = [];
        foreach ($filePaths as $path) {
            if (Storage::disk('local')->exists($path) && ! Storage::disk('local')->delete($path)) {
                $failedFiles[] = $path;
            }
        }

        if ($this->editingTaskId === $taskId) {
            $this->cancelEditTask();
        }
        if ($this->viewingSubmissionsTaskId === $taskId) {
            $this->closeSubmissions();
        }

        if ($failedFiles) {
            Log::warning('Gagal menghapus berkas pengumpulan tugas.', ['task_id' => $taskId, 'paths' => $failedFiles]);
            Notification::make()->title('Tugas dihapus, tetapi beberapa berkas gagal dihapus')->warning()->send();

            return;
        }

        Notification::make()->title('Tugas berhasil dihapus')->success()->send();
    }

    public function getTaskCountsProperty(): array
    {
        $tasks = $this->tasks;

        return [
            'all' => $tasks->count(),
            'pending' => $tasks->filter(fn (Tugas $task) => $task->pengumpulanTugas->isEmpty())->count(),
            'submitted' => $tasks->filter(fn (Tugas $task) => $task->pengumpulanTugas->isNotEmpty())->count(),
        ];
    }

    public function getFilteredTasksProperty()
    {
        return $this->tasks
            ->filter(fn (Tugas $task) => match ($this->filter) {
                'pending' => $task->pengumpulanTugas->isEmpty(),
                'submitted' => $task->pengumpulanTugas->isNotEmpty(),
                default => true,
            })
            ->values();
    }

    public function setFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'pending', 'submitted'], true)) {
            $this->filter = $filter;
        }
    }

    public function openSubmissionForm(int $taskId): void
    {
        $task = $this->findTaskForCurrentStudent($taskId);
        $this->authorizeStudentSubmissionAccess($task);

        if ($task->pengumpulanTugas()->where('nim', $this->currentStudentNim())->exists()) {
            Notification::make()
                ->title('Tugas ini sudah dikumpulkan')
                ->warning()
                ->send();

            return;
        }

        $this->selectedTaskId = $task->id;
        $this->editingSubmission = false;
        $this->submissionForm->fill();
        $this->resetValidation();
    }

    public function editSubmission(int $taskId): void
    {
        $task = $this->findTaskForCurrentStudent($taskId);
        $this->authorizeStudentSubmissionAccess($task);
        $submission = $task->pengumpulanTugas()->where('nim', $this->currentStudentNim())->first();
        abort_unless($submission, 404);

        $this->selectedTaskId = $task->id;
        $this->editingSubmission = true;
        if (! Storage::disk('local')->exists($submission->file_tugas)) {
            Notification::make()->title('Berkas sebelumnya tidak ditemukan. Silakan unggah kembali.')->warning()->send();
        }
        $this->submissionForm->fill(['file' => $submission->file_tugas]);
        $this->resetValidation();
    }

    public function submitTask(): void
    {
        abort_unless($this->selectedTaskId, 404);
        $nim = $this->currentStudentNim();
        $task = $this->findTaskForCurrentStudent($this->selectedTaskId);
        $this->authorizeStudentSubmissionAccess($task);

        $validated = $this->submissionForm->getState();
        $file = $validated['file'];

        if (is_string($file)) {
            DB::transaction(function () use ($task, $nim, $file): void {
                $task = Tugas::query()->lockForUpdate()->findOrFail($task->id);
                $this->ensureStudentTaskClass($task);
                $this->authorizeStudentSubmissionAccess($task);
                $submission = $task->pengumpulanTugas()->where('nim', $nim)->first();
                if (! $this->editingSubmission || ! $submission || $submission->file_tugas !== $file || ! Storage::disk('local')->exists($file)) {
                    throw ValidationException::withMessages(['submissionData.file' => 'Berkas pengumpulan tidak ditemukan atau telah berubah.']);
                }
            });

            $this->closeSubmissionForm();
            Notification::make()->title('Pengumpulan tidak berubah')->success()->send();

            return;
        }

        Validator::make(['submissionData' => ['file' => $file]], [
            'submissionData.file' => ['required', 'file', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar', 'max:10240'],
        ])->validate();
        abort_unless($file instanceof TemporaryUploadedFile, 422);
        $filePath = $file->store("pengumpulan-tugas/{$nim}", 'local');
        if (! $filePath) {
            throw new RuntimeException('File tugas gagal disimpan.');
        }

        try {
            $oldPath = DB::transaction(function () use ($task, $nim, $filePath): ?string {
                $task = Tugas::query()->lockForUpdate()->findOrFail($task->id);
                $this->ensureStudentTaskClass($task);
                $this->authorizeStudentSubmissionAccess($task);
                $submission = $task->pengumpulanTugas()->where('nim', $nim)->first();

                if ($this->editingSubmission && ! $submission) {
                    throw ValidationException::withMessages(['submissionData.file' => 'Pengumpulan tidak ditemukan.']);
                }
                if (! $this->editingSubmission && $submission) {
                    throw ValidationException::withMessages(['submissionData.file' => 'Tugas ini sudah dikumpulkan.']);
                }

                $oldPath = $submission?->file_tugas;
                $values = [
                    'tanggal_kumpul' => now(),
                    'file_tugas' => $filePath,
                    'status_pengumpulan' => now()->greaterThan($task->deadline) ? 'Terlambat' : 'Tepat Waktu',
                ];
                if ($submission) {
                    $submission->update($values);
                } else {
                    $task->pengumpulanTugas()->create(['nim' => $nim] + $values);
                }

                return $oldPath;
            });
        } catch (\Throwable $exception) {
            if (! Storage::disk('local')->delete($filePath)) {
                Log::warning('Gagal menghapus berkas tugas yang tidak tersimpan.', ['path' => $filePath]);
            }
            throw $exception;
        }

        $wasEditing = $this->editingSubmission;
        $this->closeSubmissionForm();

        if ($oldPath && $oldPath !== $filePath && ! $this->deleteSubmissionFile($oldPath)) {
            Notification::make()->title('Pengumpulan diperbarui, tetapi berkas lama gagal dihapus')->warning()->send();

            return;
        }

        Notification::make()->title($wasEditing ? 'Pengumpulan berhasil diperbarui' : 'Tugas berhasil dikumpulkan')->success()->send();
    }

    public function closeSubmissionForm(): void
    {
        $this->selectedTaskId = null;
        $this->editingSubmission = false;
        $this->submissionForm->fill();
        $this->resetValidation();
    }

    public function getSelectedTaskProperty(): ?Tugas
    {
        if (! $this->selectedTaskId) {
            return null;
        }

        return $this->findTaskForCurrentStudent($this->selectedTaskId);
    }

    public function downloadSubmission(int $submissionId)
    {
        $submission = PengumpulanTugas::query()
            ->whereKey($submissionId)
            ->where('nim', $this->currentStudentNim())
            ->first();

        abort_unless($submission, 404);
        $task = $this->findTaskForCurrentStudent($submission->id_tugas);
        $this->authorizeStudentSubmissionAccess($task);
        abort_unless(Storage::disk('local')->exists($submission->file_tugas), 404);

        return Storage::disk('local')->download($submission->file_tugas);
    }

    public function showSubmission(int $submissionId): void
    {
        $this->viewingSubmissionId = $submissionId;
        $this->viewingSubmission;
    }

    public function closeSubmission(): void
    {
        $this->viewingSubmissionId = null;
    }

    public function getViewingSubmissionProperty(): ?PengumpulanTugas
    {
        if (! $this->viewingSubmissionId) {
            return null;
        }

        $submission = PengumpulanTugas::query()
            ->where('nim', $this->currentStudentNim())
            ->find($this->viewingSubmissionId);
        abort_unless($submission, 404);
        $task = $this->findTaskForCurrentStudent($submission->id_tugas);
        $this->authorizeStudentSubmissionAccess($task);

        return $submission;
    }

    public function confirmDeleteSubmissionAction(): Action
    {
        return Action::make('confirmDeleteSubmission')
            ->label(__('filament-actions::delete.single.label'))
            ->color('danger')
            ->icon('heroicon-o-trash')
            ->requiresConfirmation()
            ->modalHeading(__('filament-actions::delete.single.modal.heading', ['label' => 'Tugas']))
            ->modalDescription('The submitted file will also be deleted. This action cannot be undone.')
            ->modalSubmitActionLabel(__('filament-actions::delete.single.modal.actions.delete.label'))
            ->modalCancelActionLabel(__('filament-actions::modal.actions.cancel.label'))
            ->action(function (array $arguments): void {
                $submissionId = filter_var($arguments['submissionId'] ?? null, FILTER_VALIDATE_INT);
                abort_unless($submissionId !== false && $submissionId > 0, 404);
                $this->deleteSubmission($submissionId);
            });
    }

    protected function deleteSubmission(int $submissionId): void
    {
        $nim = $this->currentStudentNim();
        $submission = PengumpulanTugas::query()->where('nim', $nim)->findOrFail($submissionId);
        $task = $this->findTaskForCurrentStudent($submission->id_tugas);
        $this->authorizeStudentSubmissionAccess($task);
        $path = DB::transaction(function () use ($task, $nim, $submissionId): string {
            $task = Tugas::query()->lockForUpdate()->findOrFail($task->id);
            $this->ensureStudentTaskClass($task);
            $this->authorizeStudentSubmissionAccess($task);
            $submission = $task->pengumpulanTugas()->where('nim', $nim)->findOrFail($submissionId);
            $path = $submission->file_tugas;
            $submission->delete();

            return $path;
        });

        if (! $this->deleteSubmissionFile($path)) {
            Notification::make()->title('Pengumpulan dihapus, tetapi berkas gagal dihapus')->warning()->send();

            return;
        }
        Notification::make()->title('Pengumpulan berhasil dihapus')->success()->send();
    }

    protected function deleteSubmissionFile(string $path): bool
    {
        if (! Storage::disk('local')->exists($path) || Storage::disk('local')->delete($path)) {
            return true;
        }
        Log::warning('Gagal menghapus berkas pengumpulan tugas.', ['path' => $path]);

        return false;
    }

    protected function authorizeStudentSubmissionAccess(Tugas $task): void
    {
        $this->currentStudentNim();
        app(StudentSubmissionAccess::class)->authorize(Auth::guard('mahasiswa')->user(), $task);
    }

    protected function ensureStudentTaskClass(Tugas $task): void
    {
        $kelasId = Auth::guard('mahasiswa')->user()?->id_kelas;
        abort_unless($task->id_kelas === null || (string) $task->id_kelas === (string) $kelasId, 404);
    }

    protected function currentStudentNim(): string
    {
        abort_unless($this->isMahasiswaPanel(), 403);
        $nim = Auth::guard('mahasiswa')->user()?->getAuthIdentifier();

        abort_unless($nim, 403);

        return (string) $nim;
    }

    protected function findTaskForCurrentStudent(int $taskId): Tugas
    {
        $kelasId = Auth::guard('mahasiswa')->user()?->id_kelas;

        return Tugas::query()
            ->where(function (Builder $query) use ($kelasId): void {
                if ($kelasId) {
                    $query->where('id_kelas', $kelasId)
                        ->orWhereNull('id_kelas');

                    return;
                }

                $query->whereNull('id_kelas');
            })
            ->with('pengumpulanTugas')
            ->findOrFail($taskId);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
