<?php

namespace App\Http\Controllers\Cleaner;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CleanerAuthController extends Controller
{
    public function showLoginForm()
    {
        return view('cleaner.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('cleaner')->attempt(
            $credentials + ['role' => 'cleaner'],
            $request->boolean('remember')
        )) {
            return back()
                ->withErrors(['email' => 'Email atau password tidak valid untuk akun Cleaner.'])
                ->onlyInput('email');
        }

        $user = Auth::guard('cleaner')->user();

        if (! $user->cleaner || ! $user->cleaner->is_active) {
            Auth::guard('cleaner')->logout();

            return back()
                ->withErrors(['email' => 'Profil Cleaner tidak aktif. Hubungi Admin.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('cleaner.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('cleaner')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('cleaner.login');
    }
}
