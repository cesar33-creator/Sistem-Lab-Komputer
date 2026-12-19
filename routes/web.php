<?php

use App\Http\Controllers\UnifiedLoginController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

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