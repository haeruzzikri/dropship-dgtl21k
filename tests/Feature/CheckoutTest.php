<?php

namespace Tests\Feature;

use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingAddress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('shipping_markup_value', '5000');
        Setting::set('shipping_origin_city_id', '12645');
    }

    protected function makeCustomer(): User
    {
        return User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);
    }

    protected function makeAddress(User $customer, array $overrides = []): ShippingAddress
    {
        return $customer->shippingAddresses()->create(array_merge([
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'destination_id' => '12645',
            'province_name' => 'DKI JAKARTA',
            'city_name' => 'KOTA ADM. JAKARTA SELATAN',
            'district_name' => 'KEBAYORAN BARU',
            'detail_address' => 'Jl. Merdeka No. 10',
            'postal_code' => '12170',
            'is_primary' => true,
        ], $overrides));
    }

    public function test_guest_cannot_access_checkout(): void
    {
        $this->get('/checkout')->assertRedirect('/login');
    }

    public function test_unverified_otp_user_cannot_access_checkout(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'email_verified_at' => null]);

        $this->actingAs($customer)->get('/checkout')->assertRedirect(route('verify-otp.show'));
    }

    public function test_checkout_page_shows_global_shipping_level_options(): void
    {
        Setting::set('shipping_markup_value', '5000');
        Setting::set('shipping_origin_city_id', '12645');

        $customer = $this->makeCustomer();
        $this->makeAddress($customer);
        $product = Product::factory()->create(['price' => 100000, 'stock' => 10, 'weight_grams' => 500]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);

        $response = $this->actingAs($customer)->get('/checkout');

        // Dua level layanan global tampil sebagai radio button; kurir tidak dipilih manual.
        $response->assertOk()
            ->assertSee('Pengiriman Hemat')
            ->assertSee('Pengiriman Reguler')
            ->assertDontSee('Pilih Kurir')
            ->assertDontSee('value="jne"')
            ->assertDontSee('value="tiki"')
            ->assertDontSee('value="pos"');
    }

    public function test_checkout_stores_order_with_selected_reguler_shipping_level(): void
    {
        $customer = $this->makeCustomer();
        $address = $this->makeAddress($customer);
        $product = Product::factory()->create(['price' => 100000, 'stock' => 5, 'weight_grams' => 500]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);

        $response = $this->actingAs($customer)->post('/checkout', [
            'address_id' => $address->id,
            'shipping_level' => 'reguler',
        ]);

        $response->assertRedirect();

        $order = Order::first();

        // Data mock tidak punya layanan REG, jadi level reguler memakai termurah kedua
        // (CTC 12000 + margin 5000); hemat tetap OKE 14000.
        $this->assertEquals(17000, (int) $order->shipping_fee);
        $this->assertEquals(5000, (int) $order->shipping_markup);

        $packages = $order->shipping_packages_json;
        $this->assertCount(1, $packages);
        $this->assertEquals('CTC', $packages[0]['service']);
        $this->assertEquals(12000, $packages[0]['original_cost']);
        $this->assertEquals(17000, $packages[0]['final_cost']);
        $this->assertEquals(100000 + 17000, (int) $order->grand_total);
    }

    public function test_checkout_rejects_invalid_shipping_level(): void
    {
        $customer = $this->makeCustomer();
        $address = $this->makeAddress($customer);
        $product = Product::factory()->create(['price' => 100000, 'stock' => 10, 'weight_grams' => 500]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer)
            ->from('/checkout')
            ->post('/checkout', [
                'address_id' => $address->id,
                'shipping_level' => 'ekspres',
            ])
            ->assertSessionHasErrors('shipping_level');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_creates_order_with_accurate_totals_and_discount(): void
    {
        $customer = $this->makeCustomer();
        $address = $this->makeAddress($customer);
        $product = Product::factory()->create(['price' => 100000, 'stock' => 10, 'weight_grams' => 500]);
        Discount::factory()->create(['code' => 'HEMA10', 'type' => 'percentage', 'value' => 10, 'is_active' => true]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);

        $response = $this->actingAs($customer)->post('/checkout', [
            'address_id' => $address->id,
            'discount_code' => 'HEMA10',
        ]);

        $response->assertRedirect();

        $order = Order::first();

        $this->assertNotNull($order);
        $this->assertEquals(200000, (int) $order->total_product_amount);
        $this->assertEquals(14000, (int) $order->shipping_fee);
        $this->assertEquals(5000, (int) $order->shipping_markup);
        $this->assertEquals('HEMA10', $order->discount_code);
        $this->assertEquals(20000, (int) $order->discount_amount);
        $this->assertEquals(194000, (int) $order->grand_total);
        $this->assertEquals('pending', $order->status);
        $this->assertStringStartsWith('mock-', (string) $order->snap_token);
        $this->assertStringContainsString('JNE', (string) $order->shipping_courier);
        $this->assertEquals(1, $order->items()->count());

        // Single origin: satu paket ongkir dengan breakdown transparan.
        $packages = $order->shipping_packages_json;
        $this->assertCount(1, $packages);
        $this->assertEquals('12645', $packages[0]['origin']);
        $this->assertEquals('Jakarta Selatan', $packages[0]['origin_label']);
        $this->assertEquals(500 * 2, $packages[0]['weight']); // 500 g x qty 2
        $this->assertEquals(9000, $packages[0]['original_cost']);
        $this->assertEquals(5000, $packages[0]['markup']);
        $this->assertEquals(14000, $packages[0]['final_cost']);

        $item = $order->items()->first();
        $this->assertEquals(2, $item->quantity);
        $this->assertEquals(200000, (int) $item->subtotal);

        $this->assertEquals(8, $product->fresh()->stock);

        $this->assertDatabaseCount('cart_items', 0);

        $addressJson = $order->shipping_address_json;
        $this->assertEquals('Budi Santoso', $addressJson['recipient_name']);
        $this->assertEquals('081234567890', $addressJson['phone']);
        $this->assertEquals('12645', $addressJson['destination_id']);
        $this->assertEquals('Jl. Merdeka No. 10', $addressJson['detail_address']);
        $this->assertEquals('KEBAYORAN BARU', $addressJson['district_name']);
        $this->assertEquals('KOTA ADM. JAKARTA SELATAN', $addressJson['city_name']);
        $this->assertEquals('DKI JAKARTA', $addressJson['province_name']);
        $this->assertEquals('12170', $addressJson['postal_code']);
    }

    public function test_checkout_sums_shipping_across_multiple_supplier_origins(): void
    {
        $customer = $this->makeCustomer();
        $address = $this->makeAddress($customer);
        $shirt = Product::factory()->create([
            'price' => 100000,
            'stock' => 5,
            'weight_grams' => 500,
            'origin_destination_id' => '12645',
            'origin_label' => 'Jakarta Selatan',
        ]);
        $bag = Product::factory()->create([
            'price' => 50000,
            'stock' => 5,
            'weight_grams' => 1000,
            'origin_destination_id' => '12812',
            'origin_label' => 'Bandung',
        ]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $shirt->id, 'quantity' => 1]);
        $this->actingAs($customer)->post('/cart', ['product_id' => $bag->id, 'quantity' => 1]);

        $response = $this->actingAs($customer)->post('/checkout', [
            'address_id' => $address->id,
        ]);

        $response->assertRedirect();

        $order = Order::first();

        // Dua origin = dua paket; masing-masing termurah OKE 9000 + margin 5000 = 14000.
        $this->assertEquals(28000, (int) $order->shipping_fee);
        $this->assertEquals(10000, (int) $order->shipping_markup);
        $this->assertEquals(150000, (int) $order->total_product_amount);
        $this->assertEquals(178000, (int) $order->grand_total);

        $packages = collect($order->shipping_packages_json);
        $this->assertCount(2, $packages);
        $this->assertEqualsCanonicalizing(['12645', '12812'], $packages->pluck('origin')->all());
        $this->assertEqualsCanonicalizing([500, 1000], $packages->pluck('weight')->all());
        $this->assertEqualsCanonicalizing([14000, 14000], $packages->pluck('final_cost')->all());

        // Item tercatat per paket sesuai origin produknya.
        $byOrigin = $packages->keyBy('origin');
        $this->assertEquals($shirt->title, $byOrigin['12645']['items'][0]['title']);
        $this->assertEquals($bag->title, $byOrigin['12812']['items'][0]['title']);
    }

    public function test_checkout_applies_fixed_discount(): void
    {
        $customer = $this->makeCustomer();
        $address = $this->makeAddress($customer);
        $product = Product::factory()->create(['price' => 100000, 'stock' => 10, 'weight_grams' => 500]);
        Discount::factory()->create(['code' => 'HEMAT15K', 'type' => 'fixed', 'value' => 15000, 'is_active' => true]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);

        $this->actingAs($customer)->post('/checkout', [
            'address_id' => $address->id,
            'discount_code' => 'HEMAT15K',
        ]);

        $order = Order::first();

        $this->assertEquals(15000, (int) $order->discount_amount);
        $this->assertEquals(199000, (int) $order->grand_total);
    }

    public function test_checkout_rejects_invalid_discount_code(): void
    {
        $customer = $this->makeCustomer();
        $address = $this->makeAddress($customer);
        $product = Product::factory()->create(['price' => 100000, 'stock' => 10, 'weight_grams' => 500]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer)
            ->from('/checkout')
            ->post('/checkout', [
                'address_id' => $address->id,
                'discount_code' => 'BOGUS',
            ])
            ->assertSessionHasErrors('discount_code');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_enforces_minimum_order_for_discount(): void
    {
        $customer = $this->makeCustomer();
        $address = $this->makeAddress($customer);
        $product = Product::factory()->create(['price' => 50000, 'stock' => 10, 'weight_grams' => 500]);
        Discount::factory()->create([
            'code' => 'MIN100',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 100000,
            'is_active' => true,
        ]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer)
            ->from('/checkout')
            ->post('/checkout', [
                'address_id' => $address->id,
                'discount_code' => 'MIN100',
            ])
            ->assertSessionHasErrors('discount_code');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_rejects_another_users_address(): void
    {
        $customer = $this->makeCustomer();
        $otherCustomer = $this->makeCustomer();
        $address = $this->makeAddress($otherCustomer);
        $product = Product::factory()->create(['price' => 100000, 'stock' => 10, 'weight_grams' => 500]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer)
            ->from('/checkout')
            ->post('/checkout', [
                'address_id' => $address->id,
            ])
            ->assertSessionHasErrors('address_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_with_empty_cart_redirects_to_cart(): void
    {
        $customer = $this->makeCustomer();
        $address = $this->makeAddress($customer);

        $this->actingAs($customer)
            ->post('/checkout', [
                'address_id' => $address->id,
            ])
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseCount('orders', 0);
    }
}
