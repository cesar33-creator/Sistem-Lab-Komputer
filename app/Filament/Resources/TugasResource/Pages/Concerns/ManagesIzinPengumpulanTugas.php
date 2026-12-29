<?php

namespace App\Filament\Resources\TugasResource\Pages\Concerns;

use App\Models\IzinPengumpulanTugas;
use App\Models\Mahasiswa;
use App\Models\PengumpulanTugas;
use App\Models\Tugas;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

trait ManagesIzinPengumpulanTugas
{
    public function getPermissionStudentsProperty()
    {
        if (! $this->viewingSubmissionsTaskId) {
            return collect();
        }

        $task = $this->findDosenTask($this->viewingSubmissionsTaskId);
        if (! $task->id_kelas) {
            return collect();
        }

        $permittedNims = $this->permissionNims;

        return Mahasiswa::query()
            ->where('id_kelas', $task->id_kelas)
            ->whereNotIn('nim', PengumpulanTugas::query()->where('id_tugas', $task->id)->select('nim'))
            ->orderBy('nama_lengkap')
            ->orderBy('nim')
            ->get()
            ->each(fn (Mahasiswa $student) => $student->setAttribute(
                'has_submission_permission',
                in_array($student->nim, $permittedNims, true),
            ));
    }

    public function getPermissionNimsProperty(): array
    {
        if (! $this->viewingSubmissionsTaskId) {
            return [];
        }

        $task = $this->findDosenTask($this->viewingSubmissionsTaskId);

        return IzinPengumpulanTugas::query()->where('id_tugas', $task->id)->pluck('nim')->all();
    }

    public function grantSubmissionPermissionAction(): Action
    {
        return Action::make('grantSubmissionPermission')
            ->action(function (array $arguments): void {
                $this->changeSubmissionPermission($arguments, true);
                Notification::make()->title('Izin pengumpulan diberikan')->success()->send();
            });
    }

    public function revokeSubmissionPermissionAction(): Action
    {
        return Action::make('revokeSubmissionPermission')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Cabut Izin Pengumpulan')
            ->modalDescription('Mahasiswa tidak lagi dapat mengakses pengumpulan setelah tenggat.')
            ->modalSubmitActionLabel('Cabut Izin')
            ->modalCancelActionLabel('Batal')
            ->action(function (array $arguments): void {
                $this->changeSubmissionPermission($arguments, false);
                Notification::make()->title('Izin pengumpulan dicabut')->success()->send();
            });
    }

    protected function changeSubmissionPermission(array $arguments, bool $grant): void
    {
        $taskId = filter_var($arguments['taskId'] ?? null, FILTER_VALIDATE_INT);
        $nim = $arguments['nim'] ?? null;

        abort_unless($taskId !== false && $taskId > 0 && is_string($nim) && $nim !== '', 404);
        abort_unless($this->viewingSubmissionsTaskId === $taskId, 404);

        $ownedTask = $this->findDosenTask($taskId);

        DB::transaction(function () use ($taskId, $nim, $grant, $ownedTask): void {
            $task = Tugas::query()
                ->where('nidn_dosen', $ownedTask->nidn_dosen)
                ->lockForUpdate()
                ->findOrFail($taskId);
            abort_unless($task->id_kelas && Mahasiswa::query()
                ->where('id_kelas', $task->id_kelas)
                ->where('nim', $nim)
                ->exists(), 404);

            if ($grant) {
                IzinPengumpulanTugas::query()->firstOrCreate(['id_tugas' => $taskId, 'nim' => $nim]);
            } else {
                IzinPengumpulanTugas::query()->where('id_tugas', $taskId)->where('nim', $nim)->delete();
            }
        });
    }
}
