<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\SendOtpNotification;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    public const EXPIRY_MINUTES = 5;

    public function generate(User $user): string
    {
        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'otp_code' => Hash::make($code),
            'otp_expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
        ])->save();

        $user->notify(new SendOtpNotification($code, self::EXPIRY_MINUTES));

        return $code;
    }

    public function verify(User $user, string $code): bool
    {
        if (! $user->otp_expires_at || $user->otp_expires_at->isPast()) {
            return false;
        }

        if (! $user->otp_code || ! Hash::check($code, $user->otp_code)) {
            return false;
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ])->save();

        return true;
    }
}
