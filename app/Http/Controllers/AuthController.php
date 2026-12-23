<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    const PERCOBAAN = 5;

    public function masuk(Request $request)
    {
        $kredensial = $request->validate(['email' => 'required|string', 'password' => 'required|string']);
        $kunci = 'masuk:'.mb_strtolower($kredensial['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, self::PERCOBAAN)) {
            return $this->gagal('Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.');
        }
        if (! Auth::attempt($kredensial + ['isActive' => true])) {
            RateLimiter::hit($kunci);

            return $this->gagal('Email atau password salah.');
        }
        RateLimiter::clear($kunci);
        $request->session()->regenerate();

        return redirect($request->user()->beranda());
    }

    /** Peran selalu customer, apa pun isi permintaannya (U02). */
    public function daftar(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $d = $request->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:100|unique:users,email',
            'phone' => ['required', 'regex:/^8[0-9 ]{7,14}$/'], 'password' => 'required|string|min:8|max:72',
        ]);
        Auth::login(User::create(['phone' => '+62'.str_replace(' ', '', $d['phone']), 'role' => 'customer', 'isActive' => true] + $d));
        $request->session()->regenerate();

        return response()->json(['redirect' => $request->user()->beranda()]);
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }

    private function gagal(string $pesan)
    {
        return back()->withErrors(['password' => $pesan])->onlyInput('email');
    }
}
