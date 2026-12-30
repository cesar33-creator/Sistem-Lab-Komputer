<?php

namespace App\Filament\Resources\NilaiResource\Pages;

use App\Filament\Resources\NilaiResource;
use App\Models\JadwalLab;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use App\Support\TeachingScheduleLabel;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListNilais extends ListRecords
{
    protected static string $resource = NilaiResource::class;

    public ?string $selectedClass = null;

    public string $selectedSemester = '';

    public string $studentSemester = 'all';

    #[Locked]
    public ?string $loadedClass = null;

    #[Locked]
    public ?string $loadedSemester = null;

    /** @var array<string, array<string, string|int|float|null>> */
    public array $scores = [];

    #[Locked]
    public array $originalScores = [];

    public function getView(): string
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'dosen' => 'filament.resources.nilai-resource.pages.nilai-dosen',
            'mahasiswa' => 'filament.resources.nilai-resource.pages.nilai-mahasiswa',
            default => parent::getView(),
        };
    }

    public function getTitle(): string
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'dosen' => 'Input Nilai',
            'mahasiswa' => 'Nilai Praktikum',
            default => parent::getTitle(),
        };
    }

    public function getSubheading(): string|Htmlable|null
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'dosen' => new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Isi nilai modul, tugas, UTS, dan UAS. Nilai akhir dan grade dihitung otomatis.</span>'),
            'mahasiswa' => new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">'.e($this->studentSemesterLabel().' · Bobot: Modul 20%, Tugas 20%, UTS 30%, UAS 30%').'</span>'),
            default => null,
        };
    }

    public function getStudentGradesProperty(): Collection
    {
        $nim = Auth::guard('mahasiswa')->id();
        abort_unless(Filament::getCurrentPanel()?->getId() === 'mahasiswa' && $nim !== null, 403);

        $selection = $this->studentSemester;
        abort_unless(in_array($selection, array_merge(['all', 'unknown'], array_map('strval', range(1, 8))), true), 422);

        return Nilai::query()
            ->where('nim', $nim)
            ->whereNotNull('id_matkul')
            ->when($selection === 'unknown', fn ($query) => $query->whereNull('semester'))
            ->when(in_array($selection, array_map('strval', range(1, 8)), true), fn ($query) => $query->where('semester', (int) $selection))
            ->with('mataKuliah')
            ->orderBy('id_matkul')
            ->orderBy('id')
            ->get();
    }

    public function getStudentGradeSummaryProperty(): array
    {
        $grades = $this->studentGrades;
        $highest = $grades->sortByDesc('nilai_akhir')->first();
        $lowest = $grades->sortBy('nilai_akhir')->first();
        $average = $grades->isNotEmpty() ? round((float) $grades->avg('nilai_akhir'), 2) : null;

        return [
            'average' => $average,
            'averageGrade' => $average === null ? null : $this->gradeFor($average),
            'highest' => $highest,
            'lowest' => $lowest,
        ];
    }

    public function mount(): void
    {
        parent::mount();

        if ($this->isDosenPanel()) {
            $classOptions = $this->classOptions;
            $requestedClass = request()->query('selectedClass');
            $this->selectedClass = is_string($requestedClass) && array_key_exists($requestedClass, $classOptions)
                ? $requestedClass
                : array_key_first($classOptions);

            $requestedSemester = request()->query('selectedSemester');
            if (is_string($requestedSemester) && in_array($requestedSemester, array_merge(['unknown'], array_map('strval', range(1, 8))), true)) {
                $this->selectedSemester = $requestedSemester;
            }

            if ($this->selectedClass !== null && $this->selectedSemester !== '') {
                $this->loadClass();
            }
        }
    }

    public function studentSemesterLabel(): string
    {
        if ($this->studentSemester === 'all') {
            return 'Semua Semester';
        }
        if ($this->studentSemester === 'unknown') {
            return 'Semester belum ditentukan';
        }
        if (! in_array($this->studentSemester, array_map('strval', range(1, 8)), true)) {
            abort(422);
        }

        $semester = (int) $this->studentSemester;

        return "Semester {$semester} ".($semester % 2 ? 'Ganjil' : 'Genap');
    }

    public function getClassOptionsProperty(): array
    {
        $nidn = $this->dosenId();

        return JadwalLab::query()
            ->where('nidn_dosen', $nidn)
            ->with(['kelas.programStudi', 'mataKuliah'])
            ->get()
            ->groupBy(fn (JadwalLab $schedule): string => "{$schedule->id_kelas}:{$schedule->id_matkul}")
            ->map(fn ($schedules): string => ($schedules->first()->mataKuliah?->nama_matkul ?? 'Mata Kuliah').' · '.TeachingScheduleLabel::forMany($schedules))
            ->all();
    }

    public function loadClass(): void
    {
        if ($this->loadedClass !== null && ($this->selectedClass !== $this->loadedClass || $this->selectedSemester !== $this->loadedSemester) && $this->hasUnsavedChanges()) {
            $this->selectedClass = $this->loadedClass;
            $this->selectedSemester = $this->loadedSemester;
            Notification::make()->title('Simpan atau kembalikan perubahan sebelum mengganti kelas atau semester')->warning()->send();

            return;
        }

        if (! in_array($this->selectedSemester, array_merge(['unknown'], array_map('strval', range(1, 8))), true)) {
            throw ValidationException::withMessages(['selectedSemester' => 'Pilih semester nilai terlebih dahulu.']);
        }

        $schedule = $this->findSchedule($this->selectedClass);
        $students = $this->studentsFor($schedule);
        $existing = Nilai::query()
            ->where('id_kelas', $schedule->id_kelas)
            ->where('id_matkul', $schedule->id_matkul)
            ->where('semester', $this->selectedSemester === 'unknown' ? null : (int) $this->selectedSemester)
            ->whereIn('nim', $students->modelKeys())
            ->get()
            ->keyBy('nim');

        $this->scores = [];
        foreach ($students as $student) {
            $grade = $existing->get($student->nim);
            $this->scores[$student->nim] = [
                'modul' => $grade ? (string) $grade->nilai_modul : '',
                'tugas' => $grade ? (string) $grade->nilai_tugas : '',
                'uts' => $grade ? (string) $grade->nilai_uts : '',
                'uas' => $grade ? (string) $grade->nilai_uas : '',
            ];
        }
        $this->loadedClass = $this->selectedClass;
        $this->loadedSemester = $this->selectedSemester;
        $this->originalScores = $this->scores;
        $this->resetValidation();
    }

    public function resetScores(): void
    {
        $this->selectedClass = $this->loadedClass;
        $this->selectedSemester = $this->loadedSemester ?? '';
        $this->scores = $this->originalScores;
        $this->resetValidation();
    }

    public function moveLegacyGradesAction(): Actions\Action
    {
        return Actions\Action::make('moveLegacyGrades')
            ->label('Pindahkan Nilai Lama')
            ->visible(fn (): bool => $this->isDosenPanel() && $this->loadedSemester === 'unknown')
            ->modalHeading('Pindahkan Nilai Lama')
            ->modalDescription('Semua nilai tanpa semester untuk kelas dan mata kuliah ini, termasuk mahasiswa yang sudah pindah kelas, akan dipindahkan. Jika ada nilai pada semester tujuan, pemindahan dibatalkan.')
            ->modalSubmitActionLabel('Pindahkan Nilai')
            ->modalCancelActionLabel('Batal')
            ->form([
                Select::make('semester')
                    ->label('Semester Tujuan')
                    ->options(collect(range(1, 8))->mapWithKeys(fn (int $semester): array => [
                        $semester => "Semester {$semester} (".($semester % 2 ? 'Ganjil' : 'Genap').')',
                    ])->all())
                    ->required()
                    ->in(range(1, 8)),
            ])
            ->action(function (array $data, Actions\Action $action): void {
                $schedule = $this->currentSchedule();
                abort_unless($this->loadedSemester === 'unknown', 403);

                if ($this->hasUnsavedChanges()) {
                    Notification::make()->title('Simpan atau kembalikan perubahan nilai sebelum memindahkan')->warning()->send();
                    $action->halt();
                }

                $semester = (int) $data['semester'];
                $result = DB::transaction(function () use ($schedule, $semester): array {
                    $grades = Nilai::query()
                        ->where('id_kelas', $schedule->id_kelas)
                        ->where('id_matkul', $schedule->id_matkul)
                        ->whereNull('semester')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    if ($grades->isEmpty()) {
                        return ['error' => 'Tidak ada nilai lama untuk dipindahkan.'];
                    }

                    if ($grades->contains(fn (Nilai $grade): bool => blank($grade->nim))) {
                        return ['error' => 'Ada nilai lama tanpa NIM. Perbaiki data tersebut sebelum memindahkan nilai.'];
                    }

                    $nims = $grades->pluck('nim');
                    $duplicates = $nims->duplicates()->unique()->values();
                    $conflicts = Nilai::query()
                        ->where('id_kelas', $schedule->id_kelas)
                        ->where('id_matkul', $schedule->id_matkul)
                        ->where('semester', $semester)
                        ->whereIn('nim', $nims->all())
                        ->lockForUpdate()
                        ->pluck('nim');
                    $conflicts = $duplicates->merge($conflicts)->unique()->values();

                    if ($conflicts->isNotEmpty()) {
                        return ['error' => 'Nilai ganda atau nilai semester tujuan sudah ada untuk NIM: '.$conflicts->implode(', ').'. Tidak ada nilai yang dipindahkan.'];
                    }

                    Nilai::query()->whereKey($grades->modelKeys())->update(['semester' => $semester]);

                    return ['count' => $grades->count()];
                });

                if (isset($result['error'])) {
                    Notification::make()->title('Pemindahan dibatalkan')->body($result['error'])->danger()->send();
                    $action->halt();
                }

                $this->selectedSemester = (string) $semester;
                $this->loadClass();
                Notification::make()->title("{$result['count']} nilai dipindahkan ke semester {$semester}")->success()->send();
            });
    }

    public function getGradeRowsProperty(): array
    {
        if ($this->loadedClass === null || $this->loadedSemester === null) {
            return [];
        }

        $schedule = $this->findSchedule($this->loadedClass);
        $rows = [];
        foreach ($this->studentsFor($schedule) as $student) {
            $values = $this->scores[$student->nim] ?? [];
            $final = $this->calculateFinal($values);
            $rows[] = [
                'nim' => $student->nim,
                'name' => $student->nama_lengkap,
                'scores' => $values,
                'final' => $final,
                'grade' => $final === null ? null : $this->gradeFor($final),
            ];
        }

        return $rows;
    }

    public function getSummaryProperty(): array
    {
        $rows = collect($this->gradeRows)->filter(fn (array $row): bool => $row['final'] !== null);
        $counts = array_fill_keys(['A', 'B', 'C', 'D', 'E'], 0);
        foreach ($rows as $row) {
            $counts[$row['grade']]++;
        }

        return [
            'counts' => $counts,
            'average' => $rows->isNotEmpty() ? round($rows->avg('final'), 1) : null,
            'highest' => $rows->max('final'),
            'lowest' => $rows->min('final'),
            'passed' => $counts['A'] + $counts['B'] + $counts['C'],
            'graded' => $rows->count(),
            'total' => count($this->gradeRows),
        ];
    }

    public function saveGrades(): void
    {
        $schedule = $this->currentSchedule();
        $rows = $this->validatedRows();

        if (! collect($rows)->contains(fn (array $row): bool => $row['final'] !== null)) {
            throw ValidationException::withMessages(['scores' => 'Isi nilai lengkap setidaknya untuk satu mahasiswa.']);
        }

        DB::transaction(function () use ($schedule, $rows): void {
            foreach ($rows as $row) {
                if ($row['final'] === null) {
                    continue;
                }

                $identity = [
                    'nim' => $row['nim'],
                    'id_kelas' => $schedule->id_kelas,
                    'id_matkul' => $schedule->id_matkul,
                    'semester' => $this->loadedSemester === 'unknown' ? null : (int) $this->loadedSemester,
                ];
                $values = [
                    'nilai_modul' => round((float) $row['scores']['modul'], 2),
                    'nilai_tugas' => round((float) $row['scores']['tugas'], 2),
                    'nilai_uts' => round((float) $row['scores']['uts'], 2),
                    'nilai_uas' => round((float) $row['scores']['uas'], 2),
                    'nilai_akhir' => $row['final'],
                    'grade' => $row['grade'],
                ];

                if ($this->loadedSemester === 'unknown') {
                    $existing = Nilai::query()->where($identity)->lockForUpdate()->first();
                    if (! $existing) {
                        throw ValidationException::withMessages(['scores' => 'Pilih semester 1–8 untuk menambahkan nilai baru.']);
                    }
                    $existing->update($values);
                } else {
                    Nilai::query()->updateOrCreate($identity, $values);
                }
            }
        });

        $this->loadClass();
        Notification::make()->title('Nilai berhasil disimpan')->success()->send();
    }

    public function exportPdf(): StreamedResponse
    {
        $schedule = $this->currentSchedule()->load(['kelas', 'mataKuliah']);
        $rows = $this->validatedRows();
        $pdf = Pdf::loadView('filament.resources.nilai-resource.pages.nilai-pdf', [
            'schedule' => $schedule,
            'semester' => $this->loadedSemester,
            'rows' => $rows,
            'summary' => $this->summary,
        ])->setPaper('a4', 'landscape')->output();

        return response()->streamDownload(static function () use ($pdf): void {
            echo $pdf;
        }, 'nilai-praktikum.pdf', ['Content-Type' => 'application/pdf']);
    }

    protected function validatedRows(): array
    {
        $rows = $this->gradeRows;
        $allowedNims = array_map(fn (array $row): string => (string) $row['nim'], $rows);
        foreach (array_keys($this->scores) as $nim) {
            if (! in_array((string) $nim, $allowedNims, true)) {
                throw ValidationException::withMessages(['scores' => 'Daftar mahasiswa tidak sesuai dengan kelas yang dipilih.']);
            }
        }

        $errors = [];
        foreach ($rows as $row) {
            $values = $row['scores'];
            $original = $this->originalScores[$row['nim']] ?? [];
            $hasAny = collect(['modul', 'tugas', 'uts', 'uas'])->contains(fn (string $field): bool => filled($values[$field] ?? null));
            $hadAny = collect($original)->contains(fn ($value): bool => filled($value));
            if (! $hasAny && ! $hadAny) {
                continue;
            }
            foreach (['modul', 'tugas', 'uts', 'uas'] as $field) {
                $value = $values[$field] ?? null;
                if (! is_numeric($value) || (float) $value < 0 || (float) $value > 100) {
                    $errors["scores.{$row['nim']}.{$field}"] = 'Isi angka antara 0 dan 100.';
                }
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $rows;
    }

    protected function calculateFinal(array $values): ?float
    {
        foreach (['modul', 'tugas', 'uts', 'uas'] as $field) {
            if (! isset($values[$field]) || ! is_numeric($values[$field]) || (float) $values[$field] < 0 || (float) $values[$field] > 100) {
                return null;
            }
        }

        return round(round((float) $values['modul'], 2) * 0.2
            + round((float) $values['tugas'], 2) * 0.2
            + round((float) $values['uts'], 2) * 0.3
            + round((float) $values['uas'], 2) * 0.3, 2);
    }

    protected function gradeFor(float $final): string
    {
        return match (true) {
            $final >= 85 => 'A',
            $final >= 80 => 'B',
            $final >= 65 => 'C',
            $final >= 50 => 'D',
            default => 'E',
        };
    }

    protected function currentSchedule(): JadwalLab
    {
        if ($this->loadedClass === null || $this->selectedClass !== $this->loadedClass || $this->loadedSemester === null || $this->selectedSemester !== $this->loadedSemester) {
            throw ValidationException::withMessages(['selectedClass' => 'Pilih kelas dan semester terlebih dahulu.']);
        }

        return $this->findSchedule($this->loadedClass);
    }

    protected function findSchedule(?string $selection): JadwalLab
    {
        $nidn = $this->dosenId();
        abort_unless(is_string($selection) && preg_match('/^(\d+):(\d+)$/', $selection, $matches), 404);

        return JadwalLab::query()
            ->where('nidn_dosen', $nidn)
            ->where('id_kelas', (int) $matches[1])
            ->where('id_matkul', (int) $matches[2])
            ->firstOrFail();
    }

    protected function studentsFor(JadwalLab $schedule): Collection
    {
        return Mahasiswa::query()
            ->where('id_kelas', $schedule->id_kelas)
            ->orderBy('nama_lengkap')
            ->orderBy('nim')
            ->get();
    }

    protected function hasUnsavedChanges(): bool
    {
        foreach ($this->originalScores as $nim => $values) {
            foreach (['modul', 'tugas', 'uts', 'uas'] as $field) {
                if ((string) ($this->scores[$nim][$field] ?? '') !== (string) ($values[$field] ?? '')) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function dosenId(): string
    {
        $nidn = Auth::guard('dosen')->id();
        abort_unless($this->isDosenPanel() && $nidn, 403);

        return (string) $nidn;
    }

    protected function isDosenPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'dosen';
    }

    protected function getHeaderActions(): array
    {
        return in_array(Filament::getCurrentPanel()?->getId(), ['dosen', 'mahasiswa'], true)
            ? []
            : [Actions\CreateAction::make()];
    }
}
