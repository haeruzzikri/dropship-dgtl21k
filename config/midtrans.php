<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Midtrans Snap
    |--------------------------------------------------------------------------
    |
    | Kredensial diambil dari https://dashboard.sandbox.midtrans.com.
    | Jika server_key/client_key dikosongkan, MidtransService berjalan dalam
    | mode mock (token snap diawali "mock-") agar alur checkout tetap bisa diuji.
    |
    */

    'server_key' => env('MIDTRANS_SERVER_KEY', ''),

    'client_key' => env('MIDTRANS_CLIENT_KEY', ''),

    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),

    // Sanitasi input transaksi & verifikasi kartu 3DS (disarankan aktif oleh Midtrans).
    'is_sanitized' => env('MIDTRANS_IS_SANITIZED', true),

    'is_3ds' => env('MIDTRANS_IS_3DS', true),

    'enabled_payments' => ['gopay', 'shopeepay', 'qris', 'bank_transfer', 'cstore'],

];
