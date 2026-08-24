<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! auth()->attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->withInput($request->only('email'));
        }

        $user = auth()->user();

        if ($user->role !== 'customer') {
            auth()->logout();

            return back()
                ->withErrors(['email' => 'Akun ini bukan akun customer. Silakan gunakan Login Admin.'])
                ->withInput($request->only('email'));
        }

        if (! $user->hasVerifiedOtp()) {
            return redirect()->route('verify-otp.show');
        }

        return redirect()->intended(route('dashboard'));
    }
}
