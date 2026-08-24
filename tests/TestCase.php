<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Test tidak boleh menyentuh API Midtrans sungguhan meskipun .env berisi
        // kredensial asli. Tanpa override ini, service keluar dari mode mock dan
        // alur checkout mencoba memanggil Snap API. Kelas test yang butuh SDK
        // (mis. MidtransIntegrationTest) meng-override kembali setelah setUp().
        config([
            'midtrans.server_key' => '',
            'midtrans.client_key' => '',
        ]);
    }
}
