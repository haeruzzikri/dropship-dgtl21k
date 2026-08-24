<?php

return [

    /*
    |--------------------------------------------------------------------------
    | RajaOngkir API (Komerce)
    |--------------------------------------------------------------------------
    |
    | Dapatkan API key dari https://rajaongkir.komerce.id.
    | Jika dikosongkan, ShippingService akan berjalan dalam mode mock
    | agar alur katalog/checkout tetap bisa diuji.
    |
    | origin_city_id = ID destinasi asal (level kecamatan) dari endpoint
    | destination/domestic-destination milik Komerce.
    |
    */

    'api_key' => env('RAJAONGKIR_API_KEY', ''),

    'base_url' => env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'),

    'couriers' => ['jne', 'tiki', 'pos'],

    'origin_city_id' => env('RAJAONGKIR_ORIGIN_CITY_ID', null),

    // Beberapa kurir dipisah koma: Komerce menghitung semua kurir sekaligus dalam satu request.
    'default_courier' => env('RAJAONGKIR_DEFAULT_COURIER', 'jne,jnt,sicepat'),

];