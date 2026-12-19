<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UnifiedLoginController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string'],
            'password'   => ['required', 'string'],
        ]);

        $identifier = trim($credentials['identifier']);
        $password   = $credentials['password'];

        // 1. Cek Mahasiswa (identifier = NIM, password = NIM atau kolom password jika tersedia)
        $mahasiswa = Mahasiswa::query()
            ->where('nim', $identifier)
            ->first();

        if ($mahasiswa) {
            $validMahasiswaPassword = $this->isValidIdentifierPassword(
                record: $mahasiswa,
                expectedCode: (string) $mahasiswa->nim,
                inputPassword: $password
            );

            if ($validMahasiswaPassword) {
                Auth::guard('mahasiswa')->login($mahasiswa, $request->boolean('remember'));
                $request->session()->regenerate();

                return redirect()->intended('/mahasiswa');
            }
        }

        // 2. Cek Dosen (identifier = NIDN, password = NIDN atau kolom password jika tersedia)
        $dosen = Dosen::query()
            ->where('nidn', $identifier)
            ->first();

        if ($dosen) {
            $validDosenPassword = $this->isValidIdentifierPassword(
                record: $dosen,
                expectedCode: (string) $dosen->nidn,
                inputPassword: $password
            );

            if ($validDosenPassword) {
                Auth::guard('dosen')->login($dosen, $request->boolean('remember'));
                $request->session()->regenerate();

                return redirect()->intended('/dosen');
            }
        }

        // 3. Cek Admin / User (hanya berdasarkan email, tanpa kolom username)
        if (Schema::hasTable('users')) {
            $admin = User::query()
                ->where('email', $identifier)
                ->first();

            if ($admin && ! empty($admin->password) && Hash::check($password, $admin->password)) {
                Auth::guard('web')->login($admin, $request->boolean('remember'));
                $request->session()->regenerate();

                return redirect()->intended('/admin');
            }
        }

        return back()
            ->withInput($request->only('identifier', 'remember'))
            ->withErrors([
                'identifier' => 'NIM, NIDN, Email, atau password tidak sesuai.',
            ]);
    }

    private function isValidIdentifierPassword(object $record, string $expectedCode, string $inputPassword): bool
    {
        // Jika password yang dimasukkan sama persis dengan NIM/NIDN
        if ($inputPassword === $expectedCode) {
            return true;
        }

        // Jika kolom password ada dan terisi di database, cek juga via Hash::check
        $storedPassword = $record->getAttribute('password');
        if (is_string($storedPassword) && $storedPassword !== '') {
            return Hash::check($inputPassword, $storedPassword);
        }

        return false;
    }
}