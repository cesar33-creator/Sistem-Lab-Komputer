<?php

namespace App\Http\Controllers;

use App\Models\PengumpulanTugas;
use App\Services\StudentSubmissionAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentSubmissionPreviewController extends Controller
{
    public function __invoke(Request $request, int $submissionId, StudentSubmissionAccess $access): BinaryFileResponse
    {
        $student = $request->user('mahasiswa');
        $submission = PengumpulanTugas::query()
            ->where('nim', $student->getAuthIdentifier())
            ->with('tugas')
            ->findOrFail($submissionId);

        abort_unless($submission->tugas, 404);
        $access->authorize($student, $submission->tugas);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($submission->file_tugas), 404);
        abort_unless(strtolower(pathinfo($submission->file_tugas, PATHINFO_EXTENSION)) === 'pdf'
            && mime_content_type($disk->path($submission->file_tugas)) === 'application/pdf', 415);

        return response()->file($disk->path($submission->file_tugas), [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "frame-ancestors 'self'",
        ])->setPrivate();
    }
}
