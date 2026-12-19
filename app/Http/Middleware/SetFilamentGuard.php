<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetFilamentGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = session('filament_active_guard');

        if ($guard && in_array($guard, ['web', 'mahasiswa', 'dosen'], true) && Auth::guard($guard)->check()) {
            Auth::shouldUse($guard);
        } elseif (Auth::guard('mahasiswa')->check()) {
            Auth::shouldUse('mahasiswa');
            session(['filament_active_guard' => 'mahasiswa']);
        } elseif (Auth::guard('dosen')->check()) {
            Auth::shouldUse('dosen');
            session(['filament_active_guard' => 'dosen']);
        } elseif (Auth::guard('web')->check()) {
            Auth::shouldUse('web');
            session(['filament_active_guard' => 'web']);
        }

        return $next($request);
    }
}