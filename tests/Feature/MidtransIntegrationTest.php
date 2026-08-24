<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingAddress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MidtransIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-test-server-key';

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('shipping_markup_value', '5000');
        Setting::set('shipping_origin_city_id', '12645');

        // Kredensial tersedia: MidtransService keluar dari mode mock dan memakai SDK.
        config([
            'midtrans.server_key' => self::SERVER_KEY,
            'midtrans.client_key' => 'SB-Mid-test-client-key',
            'midtrans.is_production' => false,
            'midtrans.is_sanitized' => true,
            'midtrans.is_3ds' => true,
        ]);
    }

    protected function makeCustomer(): User
    {
        return User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);
    }

    protected function makeAddress(User $customer): ShippingAddress
    {
        return $customer->shippingAddresses()->create([
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'destination_id' => '12645',
            'province_name' => 'DKI JAKARTA',
            'city_name' => 'KOTA ADM. JAKARTA SELATAN',
            'district_name' => 'KEBAYORAN BARU',
            'detail_address' => 'Jl. Merdeka No. 10',
            'postal_code' => '12170',
            'is_primary' => true,
        ]);
    }

    public function test_checkout_flow_requests_snap_token_from_sdk_and_stores_it(): void
    {
        $customer = $this->makeCustomer();
        $address = $this->makeAddress($customer);
        $product = Product::factory()->create(['price' => 100000, 'stock' => 5, 'weight_grams' => 500]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);

        $capturedPayload = null;

        // Partial mock yang TETAP memanggil konstruktor asli (agar properti terisi),
        // hanya memalsukan pemanggilan SDK (\Midtrans\Snap::getSnapToken
        // dibungkus dalam MidtransService::snapTokenFromSdk agar mudah dipalsukan).
        $midtrans = \Mockery::mock(\App\Services\MidtransService::class.'[snapTokenFromSdk]', [])
            ->shouldAllowMockingProtectedMethods();

        $midtrans->shouldReceive('snapTokenFromSdk')
            ->once()
            ->andReturnUsing(function (array $payload) use (&$capturedPayload) {
                $capturedPayload = $payload;

                return 'SDK-TOKEN-123';
            });

        $this->app->instance(\App\Services\MidtransService::class, $midtrans);

        $response = $this->actingAs($customer)->post('/checkout', [
            'address_id' => $address->id,
        ]);

        $response->assertRedirect();

        $order = Order::first();

        $this->assertNotNull($order);
        $this->assertEquals('pending', $order->status);
        $this->assertSame('SDK-TOKEN-123', $order->snap_token);

        // Format order_number unik: timestamp penuh + random alfanumerik.
        $this->assertMatchesRegularExpression(
            '/^DGT-\d{14}-[A-Z0-9]{6}$/',
            $order->order_number,
        );

        // Payload transaksi sesuai spesifikasi Snap.
        $this->assertSame($order->order_number, $capturedPayload['transaction_details']['order_id']);
        $this->assertEquals(114000, $capturedPayload['transaction_details']['gross_amount']); // 100000 + ongkir 14000
        $this->assertSame($customer->email, $capturedPayload['customer_details']['email']);
        $this->assertSame('Budi Santoso', $capturedPayload['customer_details']['first_name']);
        $this->assertSame('081234567890', $capturedPayload['customer_details']['phone']);

        // Custom expiry sengaja tidak dikirim: biarkan Midtrans memakai default
        // 24 jam dari waktu server mereka agar bebas masalah timezone drift.
        $this->assertArrayNotHasKey('custom_expiry', $capturedPayload);

        // Item khusus "Ongkos Kirim" ditambahkan setelah item produk.
        $names = array_column($capturedPayload['item_details'], 'name');
        $this->assertContains('Ongkos Kirim', $names);

        $shippingItem = $capturedPayload['item_details'][array_search('Ongkos Kirim', $names, true)];
        $this->assertEquals(14000, $shippingItem['price']);

        // Total item_details harus sama dengan gross_amount (aturan validasi Midtrans).
        $itemsTotal = array_reduce(
            $capturedPayload['item_details'],
            fn (int $carry, array $item) => $carry + ((int) $item['price'] * (int) $item['quantity']),
            0,
        );
        $this->assertEquals(114000, $itemsTotal);
    }

    public function test_unconfigured_credentials_fall_back_to_mock_token(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);

        $service = new \App\Services\MidtransService;
        $order = Order::factory()->create(['status' => 'pending']);

        $token = $service->getSnapToken($order);

        $this->assertStringStartsWith('mock-', $token);
        $this->assertTrue($service->isMock());
    }

    public function test_checkout_json_response_returns_snap_token_for_snap_popup(): void
    {
        // Paksa mode mock untuk test ini agar tidak memanggil API Midtrans sungguhan.
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);

        $customer = $this->makeCustomer();
        $address = $this->makeAddress($customer);
        $product = Product::factory()->create(['price' => 50000, 'stock' => 5, 'weight_grams' => 250]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);

        // Mode mock (kredensial kosong pada lingkungan test) → token berawalan "mock-".
        $this->actingAs($customer)
            ->postJson('/checkout', ['address_id' => $address->id])
            ->assertOk()
            ->assertJsonPath('mock', true)
            ->assertJsonStructure(['snap_token', 'mock', 'order_number', 'redirect_url']);

        $order = Order::first();
        $this->assertSame('pending', $order->status);
        $this->assertStringStartsWith('mock-', (string) $order->snap_token);
    }

    public function test_checkout_json_validation_errors_return_422(): void
    {
        $customer = $this->makeCustomer();
        $address = $this->makeAddress($customer);
        $product = Product::factory()->create(['price' => 50000, 'stock' => 5]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer)
            ->postJson('/checkout', ['address_id' => $address->id, 'discount_code' => 'BOGUS'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('discount_code');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_webhook_callback_alias_route_marks_order_as_paid_with_valid_signature(): void
    {
        $order = Order::factory()->create(['status' => 'pending', 'grand_total' => 114000]);

        $this->postJson('/api/payments/midtrans/callback', [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => '114000',
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'va_numbers' => [
                ['bank' => 'bca', 'va_number' => '880812345678'],
            ],
            'signature_key' => hash('sha512', $order->order_number.'200'.'114000'.self::SERVER_KEY),
        ])->assertOk();

        $order->refresh();

        $this->assertEquals('paid', $order->status);
        $this->assertEquals('bank_transfer', $order->payment_type);
        $this->assertSame('BCA VA', $order->payment_method);
    }

    public function test_webhook_maps_other_payment_types_to_readable_payment_methods(): void
    {
        $cases = [
            'gopay' => 'GoPay',
            'qris' => 'QRIS',
        ];

        foreach ($cases as $paymentType => $expectedMethod) {
            $order = Order::factory()->create(['status' => 'pending', 'grand_total' => 114000]);

            $this->postJson('/api/payments/midtrans/callback', [
                'order_id' => $order->order_number,
                'status_code' => '200',
                'gross_amount' => '114000',
                'transaction_status' => 'settlement',
                'payment_type' => $paymentType,
                'signature_key' => hash('sha512', $order->order_number.'200'.'114000'.self::SERVER_KEY),
            ])->assertOk();

            $order->refresh();

            $this->assertEquals('paid', $order->status);
            $this->assertEquals($paymentType, $order->payment_type);
            $this->assertSame($expectedMethod, $order->payment_method);
        }
    }
}
