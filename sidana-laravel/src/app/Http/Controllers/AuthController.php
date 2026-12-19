<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Hanya akun aktif yang bisa login.
        if (! Auth::attempt($kredensial + ['is_active' => true], $request->boolean('remember'))) {
            AuditLog::catat('login.gagal', 'Email: '.$kredensial['email']);

            // [KEAMANAN] Pesan generik: tidak membedakan "email tidak terdaftar"
            // dan "password salah", agar penyerang tidak bisa menebak akun
            // mana yang ada (user enumeration).
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }

        // [KEAMANAN] Ganti ID sesi setelah login untuk mencegah session fixation.
        $request->session()->regenerate();
        AuditLog::catat('login.berhasil');

        // intended() hanya mengarah ke URL internal aplikasi (bukan open redirect).
        return redirect()->intended(route('dashboard'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request)
    {
        // [KEAMANAN – P9] Hanya field tervalidasi yang dipakai. Peran otomatis
        // 'mahasiswa' (nilai default kolom di database). Organisasi ditetapkan
        // admin setelah verifikasi keanggotaan, bukan dipilih sendiri.
        $user = User::create($request->validated());

        AuditLog::catat('registrasi', "User #{$user->id}", $user->id);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('sukses', 'Registrasi berhasil. Hubungi admin agar akun Anda dikaitkan dengan organisasi.');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        // [KEAMANAN] Hapus sesi dan buat token CSRF baru.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
