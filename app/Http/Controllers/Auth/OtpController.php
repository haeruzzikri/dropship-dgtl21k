<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OtpController extends Controller
{
    public function __construct(
        protected OtpService $otp,
    ) {}

    public function show(): View
    {
        $user = auth()->user();

        abort_unless($user && ! $user->hasVerifiedOtp(), 403);

        return view('auth.verify-otp', [
            'resendIn' => $this->resendCountdown(),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $user = $request->user();

        if (! $user || $user->hasVerifiedOtp()) {
            return redirect()->route('dashboard');
        }

        if ($this->otp->verify($user, $request->string('otp'))) {
            return redirect()->intended(route('dashboard'))
                ->with('status', 'Email berhasil diverifikasi.');
        }

        return back()
            ->withErrors(['otp' => 'Kode OTP salah atau sudah kadaluarsa.'])
            ->withInput();
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user && ! $user->hasVerifiedOtp(), 403);

        $this->otp->generate($user);
        $request->session()->put('otp_sent_at', now()->timestamp);

        return back()->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    protected function resendCountdown(): int
    {
        $sentAt = (int) session('otp_sent_at', now()->timestamp);

        return max(0, 30 - now()->diffInSeconds(now()->setTimestamp($sentAt)));
    }
}
