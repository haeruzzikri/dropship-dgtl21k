<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_destinations_endpoint_requires_auth(): void
    {
        $this->getJson('/api/shipping/destinations?search=kebayoran')->assertUnauthorized();
    }

    public function test_destinations_endpoint_validates_search_keyword(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $this->actingAs($user)->getJson('/api/shipping/destinations?search=ab')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['search']);

        $this->actingAs($user)->getJson('/api/shipping/destinations')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['search']);
    }

    public function test_destinations_endpoint_returns_mock_data(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $response = $this->actingAs($user)->getJson('/api/shipping/destinations?search=kebayoran');

        $response->assertOk()
            ->assertJsonPath('mock', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', '12638')
            ->assertJsonPath('data.0.district_name', 'KEBAYORAN LAMA')
            ->assertJsonPath('data.1.district_name', 'KEBAYORAN BARU');
    }

    public function test_cost_endpoint_applies_shipping_markup(): void
    {
        Setting::set('shipping_markup_value', '5000');
        Setting::set('shipping_origin_city_id', '12645');

        $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $response = $this->actingAs($user)->postJson('/api/shipping/cost', [
            'destination' => '12741',
            'weight' => 500,
            'courier' => 'jne',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.markup', 5000)
            ->assertJsonStructure([
                'data' => [
                    'options' => [
                        '*' => ['courier', 'service', 'original_cost', 'final_cost', 'etd'],
                    ],
                ],
            ]);

        $first = $response->json('data.options.0');
        $this->assertEquals($first['original_cost'] + 5000, $first['final_cost']);
    }

    public function test_standard_endpoint_returns_cheapest_option_with_markup(): void
    {
        Setting::set('shipping_markup_value', '5000');
        Setting::set('shipping_origin_city_id', '12645');

        $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $response = $this->actingAs($user)->postJson('/api/shipping/standard', [
            'destination' => '12741',
            'weight' => 500,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.courier', 'JNE')
            ->assertJsonPath('data.markup', 5000)
            ->assertJsonPath('data.final_cost', 14000);

        $this->assertEquals($response->json('data.original_cost') + 5000, $response->json('data.final_cost'));
    }

    public function test_standard_endpoint_requires_auth_and_validates_input(): void
    {
        $this->postJson('/api/shipping/standard', [
            'destination' => '12741',
            'weight' => 500,
        ])->assertUnauthorized();

        $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $this->actingAs($user)->postJson('/api/shipping/standard', [
            'destination' => '',
            'weight' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['destination', 'weight']);
    }

    public function test_cost_endpoint_validates_input(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $this->actingAs($user)->postJson('/api/shipping/cost', [
            'destination' => '',
            'weight' => 0,
            'courier' => 'bogus',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['destination', 'weight', 'courier']);
    }

    public function test_checkout_cost_endpoint_requires_auth(): void
    {
        $this->postJson('/api/shipping/checkout-cost', ['address_id' => 1])->assertUnauthorized();
    }

    public function test_checkout_cost_endpoint_rejects_foreign_address(): void
    {
        $owner = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);
        $other = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $address = $owner->shippingAddresses()->create([
            'recipient_name' => 'Pemilik',
            'phone' => '081234567890',
            'destination_id' => '12741',
            'province_name' => 'NTB',
            'city_name' => 'Kota Mataram',
            'district_name' => 'Selaparang',
            'detail_address' => 'Jl. Test',
        ]);

        $this->actingAs($other)->postJson('/api/shipping/checkout-cost', ['address_id' => $address->id])
            ->assertUnprocessable();
    }

    public function test_checkout_cost_endpoint_sums_multi_origin_packages(): void
    {
        Setting::set('shipping_markup_value', '5000');
        Setting::set('shipping_origin_city_id', '12645');

        $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $address = $user->shippingAddresses()->create([
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'destination_id' => '12741',
            'province_name' => 'NUSA TENGGARA BARAT',
            'city_name' => 'KOTA MATARAM',
            'district_name' => 'SELAPARANG',
            'detail_address' => 'Jl. Cakranegara No. 1',
        ]);

        $jakarta = Product::factory()->create(['price' => 100000, 'stock' => 5, 'weight_grams' => 500]);
        $bandung = Product::factory()->create([
            'price' => 50000,
            'stock' => 5,
            'weight_grams' => 1000,
            'origin_destination_id' => '12812',
            'origin_label' => 'Bandung',
        ]);

        $cart = Cart::create(['user_id' => $user->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $jakarta->id, 'quantity' => 1]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $bandung->id, 'quantity' => 1]);

        $response = $this->actingAs($user)->postJson('/api/shipping/checkout-cost', [
            'address_id' => $address->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('mock', true)
            ->assertJsonPath('data.shipping_fee', 28000) // 2 paket x (OKE 9000 + margin 5000)
            ->assertJsonPath('data.shipping_markup', 10000)
            ->assertJsonCount(2, 'data.packages')
            // Dua level layanan global: hemat (termurah) dan reguler (termurah kedua pada data mock).
            ->assertJsonPath('data.options.hemat.fee', 28000)
            ->assertJsonPath('data.options.hemat.label', 'JNE — OKE')
            ->assertJsonPath('data.options.reguler.fee', 34000)
            ->assertJsonPath('data.options.reguler.label', 'JNE — CTC')
            ->assertJsonCount(2, 'data.options.reguler.packages');

        // Produk tanpa origin (jakarta) memakai origin default setting; bandung eksplisit.
        $packages = collect($response->json('data.packages'))->keyBy('origin');
        $this->assertEquals('12645', $packages['12645']['origin']);
        $this->assertEquals('12812', $packages['12812']['origin']);
    }
}
