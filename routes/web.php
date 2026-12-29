<?php

use App\Http\Controllers\UnifiedLoginController;
use App\Http\Controllers\StudentSubmissionPreviewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    if (Auth::guard('mahasiswa')->check()) {
        return redirect('/mahasiswa');
    }

    if (Auth::guard('dosen')->check()) {
        return redirect('/dosen');
    }

    if (Auth::guard('web')->check()) {
        return redirect('/admin');
    }

    return view('auth.unified-login');
})->name('login');

// Jika ada akses GET /login, arahkan ke halaman utama /
Route::get('/login', fn () => redirect()->route('login'));

// Submit login terpadu
Route::post('/login', [UnifiedLoginController::class, 'login'])->name('login.submit');

Route::get('/mahasiswa/pengumpulan/{submissionId}/preview', StudentSubmissionPreviewController::class)
    ->middleware('auth:mahasiswa')
    ->whereNumber('submissionId')
    ->name('mahasiswa.pengumpulan.preview');

Route::get('/dosen/foto-profil', function () {
    $dosen = Auth::guard('dosen')->user();
    $path = $dosen?->foto;
    $directory = 'foto-dosen/'.bin2hex((string) $dosen?->getAuthIdentifier());
    abort_unless(is_string($path) && $path === $directory.'/'.basename($path) && ! str_contains($path, '\\') && Storage::disk('local')->exists($path), 404);

    return response()->file(Storage::disk('local')->path($path), [
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
    ])->setPrivate();
})->middleware('auth:dosen')->name('dosen.foto');

Route::get('/admin/foto-profil', function () {
    $admin = Auth::guard('web')->user();
    $path = $admin?->foto;
    $directory = 'foto-admin/'.bin2hex((string) $admin?->getAuthIdentifier());
    abort_unless(is_string($path) && $path === $directory.'/'.basename($path) && ! str_contains($path, '\\') && Storage::disk('local')->exists($path), 404);

    return response()->file(Storage::disk('local')->path($path), [
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
    ])->setPrivate();
})->middleware('auth:web')->name('admin.foto');

// Logout terpadu dari panel mana pun, selalu kembali ke /
Route::post('/logout', function (Request $request) {
    foreach (['mahasiswa', 'dosen', 'web'] as $guard) {
        if (Auth::guard($guard)->check()) {
            Auth::guard($guard)->logout();
        }
    }

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->name('logout');