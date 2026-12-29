<?php

namespace App\Services;

use App\Models\IzinPengumpulanTugas;
use App\Models\Mahasiswa;
use App\Models\Tugas;

class StudentSubmissionAccess
{
    public function authorize(Mahasiswa $student, Tugas $task): void
    {
        abort_unless($task->id_kelas === null || (string) $task->id_kelas === (string) $student->id_kelas, 404);
        abort_unless(
            ! now()->greaterThan($task->deadline) || IzinPengumpulanTugas::query()
                ->where('id_tugas', $task->id)
                ->where('nim', $student->getAuthIdentifier())
                ->exists(),
            403,
            'Tenggat telah berakhir. Minta izin kepada dosen untuk mengakses pengumpulan.'
        );
    }
}
