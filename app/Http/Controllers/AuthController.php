<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (! Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
        }

        // Akun yang dinonaktifkan admin tidak bisa login.
        if (! Auth::user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return back()->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi admin klinik.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        AuditLog::record(Auth::user(), 'login', 'Pengguna login.');
        return redirect()->intended('/');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        // Registrasi publik hanya membuat akun pasien; petugas/admin hanya dari admin/seeder.
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'pasien',
        ]);

        Auth::login($user);
        AuditLog::record($user, 'registrasi', "Akun pasien baru: {$user->email}.");
        return redirect('/')->with('sukses', 'Akun dibuat. Selamat datang di Klinik Sehat!');
    }

    public function logout(Request $request)
    {
        AuditLog::record(Auth::user(), 'logout', 'Pengguna logout.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
