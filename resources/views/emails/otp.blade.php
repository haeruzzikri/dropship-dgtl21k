<x-mail::message>
# Kode OTP DGTL21K

Halo, terima kasih telah memilih DGTL21K.

Berikut adalah kode OTP Anda untuk masuk ke akun:

<x-mail::panel>
**{{ $otpCode }}**
</x-mail::panel>

Kode ini berlaku selama **{{ $expiresInMinutes }} menit**.

Jaga kerahasiaan kode ini. Jangan berikan kepada siapapun.

Salam,
{{ config('app.name') }}
</x-mail::message>
