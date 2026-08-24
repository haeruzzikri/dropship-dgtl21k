<?php

namespace Tests\Unit;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Setting;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class ShippingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ShippingService $shipping;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.rajaongkir.api_key' => 'test-api-key']);
        Setting::set('shipping_markup_value', '5000');
        Setting::set('shipping_origin_city_id', '12645');

        // Paksa jalur HTTP asli (di-mock via Http::fake) seperti memanggil API Komerce sungguhan.
        $this->shipping = new ShippingService(forceMock: false);
    }

    protected function fakeKomerceDestinations(): void
    {
        Http::fake([
            '*/destination/domestic-destination*' => Http::response([
                'meta' => ['message' => 'Success Get Domestic Destinations', 'code' => 200, 'status' => 'success'],
                'data' => [
                    [
                        'id' => 12741,
                        'label' => 'SELONG, SELAPARANG, KOTA MATARAM, NUSA TENGGARA BARAT, 83115',
                        'subdistrict_name' => 'SELONG',
                        'district_name' => 'SELAPARANG',
                        'city_name' => 'KOTA MATARAM',
                        'province_name' => 'NUSA TENGGARA BARAT',
                        'zip_code' => '83115',
                    ],
                    [
                        'id' => 12504,
                        'label' => 'GAMBIR, GAMBIR, KOTA ADM. JAKARTA PUSAT, DKI JAKARTA, 10110',
                        'subdistrict_name' => 'GAMBIR',
                        'district_name' => 'GAMBIR',
                        'city_name' => 'KOTA ADM. JAKARTA PUSAT',
                        'province_name' => 'DKI JAKARTA',
                        'zip_code' => '10110',
                    ],
                ],
            ]),
        ]);
    }

    public function test_search_destinations_hits_komerce_and_normalizes_rows(): void
    {
        $this->fakeKomerceDestinations();

        $results = $this->shipping->searchDestinations('selaparang');

        $this->assertFalse($this->shipping->isMock());
        $this->assertCount(2, $results);

        $first = $results[0];
        $this->assertEquals('12741', $first['id']);
        $this->assertEquals('SELAPARANG', $first['district_name']);
        $this->assertEquals('KOTA MATARAM', $first['city_name']);
        $this->assertEquals('NUSA TENGGARA BARAT', $first['province_name']);
        $this->assertEquals('83115', $first['zip_code']);

        Http::assertSent(function ($request) {
            return $request->hasHeader('key', 'test-api-key')
                && str_contains($request->url(), '/destination/domestic-destination')
                && $request['search'] === 'selaparang'
                && (int) $request['limit'] === 15
                && (int) $request['offset'] === 0;
        });
    }

    public function test_search_destinations_caches_results_to_save_api_calls(): void
    {
        $this->fakeKomerceDestinations();

        $this->shipping->searchDestinations('selaparang');
        $cached = $this->shipping->searchDestinations('Selaparang');

        $this->assertCount(2, $cached);
        Http::assertSentCount(1);
    }

    public function test_search_destinations_returns_empty_for_blank_keyword(): void
    {
        $this->fakeKomerceDestinations();

        $this->assertSame([], $this->shipping->searchDestinations('  '));
        Http::assertNothingSent();
    }

    public function test_search_destinations_falls_back_to_mock_data_on_api_failure(): void
    {
        Http::fake([
            '*/destination/domestic-destination*' => Http::response(['meta' => ['code' => 500]], 500),
        ]);

        $results = $this->shipping->searchDestinations('kebayoran');

        $this->assertTrue($this->shipping->wasFallbackUsed());
        $this->assertTrue($this->shipping->isMock());
        $this->assertNotEmpty($results);
        $this->assertArrayHasKey('id', $results[0]);
        $this->assertArrayHasKey('label', $results[0]);
    }

    public function test_calculate_cost_posts_to_komerce_domestic_cost_and_applies_markup(): void
    {
        // Komerce menerima satu kurir per request; hanya jne yang diberi data pada test ini.
        Http::fake(function ($request) {
            if (! str_contains($request->url(), '/calculate/domestic-cost')) {
                return Http::response(['meta' => ['code' => 404]], 404);
            }

            if ($request['courier'] !== 'jne') {
                return Http::response(['meta' => ['code' => 500]], 500);
            }

            return Http::response([
                'meta' => ['message' => 'Success Calculate Domestic Shipping cost', 'code' => 200, 'status' => 'success'],
                'data' => [
                    ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'OKE', 'description' => 'Ongkos Kirim Ekonomi', 'cost' => 9000, 'etd' => '3-5 Hari'],
                    ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 12000, 'etd' => '2-3 Hari'],
                ],
            ]);
        });

        $result = $this->shipping->calculateCost('12645', '12741', 1000, 'jne');

        $this->assertEquals('12645', $result['origin']);
        $this->assertEquals('12741', $result['destination']);
        $this->assertEquals(1000, $result['weight']);
        $this->assertEquals('JNE', $result['courier']);
        $this->assertEquals(5000, $result['markup']);

        $this->assertCount(2, $result['options']);

        $oke = collect($result['options'])->firstWhere('service', 'OKE');
        $this->assertEquals(9000, $oke['original_cost']);
        $this->assertEquals(14000, $oke['final_cost']);
        $this->assertEquals('JNE', $oke['courier']);
        $this->assertEquals('3-5 Hari', $oke['etd']);

        Http::assertSent(function ($request) {
            return $request->hasHeader('key', 'test-api-key')
                && str_contains($request->url(), '/calculate/domestic-cost')
                && $request['origin'] === '12645'
                && $request['destination'] === '12741'
                && $request['weight'] === 1000
                && $request['courier'] === 'jne';
        });
    }

    public function test_calculate_cost_falls_back_to_mock_data_on_api_failure(): void
    {
        Http::fake([
            '*/calculate/domestic-cost' => Http::response(['meta' => ['code' => 400]], 400),
        ]);

        $result = $this->shipping->calculateCost('12645', '12741', 1000, 'jne');

        $this->assertTrue($this->shipping->wasFallbackUsed());

        $cheapest = collect($result['options'])->sortBy('final_cost')->first();
        $this->assertEquals('OKE', $cheapest['service']);
        $this->assertEquals(14000, $cheapest['final_cost']);
    }

    public function test_standard_cost_returns_cheapest_option_with_markup(): void
    {
        Http::fake([
            '*/calculate/domestic-cost' => Http::response([
                'meta' => ['message' => 'ok', 'code' => 200, 'status' => 'success'],
                'data' => [
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 12000, 'etd' => '2-3'],
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'OKE', 'description' => 'OKE', 'cost' => 9000, 'etd' => '3-5'],
                ],
            ]),
        ]);

        $option = $this->shipping->standardCost('12741', 500);

        $this->assertEquals('JNE', $option['courier']);
        $this->assertEquals('OKE', $option['service']);
        $this->assertEquals(9000, $option['original_cost']);
        $this->assertEquals(14000, $option['final_cost']);
        $this->assertEquals(5000, $option['markup']);
    }

    public function test_standard_cost_throws_when_origin_is_not_configured(): void
    {
        Setting::where('key', 'shipping_origin_city_id')->delete();
        config([
            'services.rajaongkir.origin_city_id' => null,
            'rajaongkir.origin_city_id' => null,
        ]);

        $this->fakeKomerceDestinations();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Kota asal pengiriman belum diatur.');

        $this->shipping->standardCost('12741', 500);
    }

    public function test_standard_cost_from_origin_uses_given_origin(): void
    {
        Http::fake([
            '*/calculate/domestic-cost' => Http::response([
                'meta' => ['message' => 'ok', 'code' => 200, 'status' => 'success'],
                'data' => [
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'OKE', 'description' => 'OKE', 'cost' => 9000, 'etd' => '3-5'],
                ],
            ]),
        ]);

        $option = $this->shipping->standardCostFromOrigin('12812', '12741', 500);

        $this->assertEquals(14000, $option['final_cost']);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/calculate/domestic-cost')
            && $request['origin'] === '12812'
            && $request['destination'] === '12741');
    }

    protected function makeCartItems(array $productsWithQuantity): Collection
    {
        $cart = Cart::create();

        foreach ($productsWithQuantity as [$product, $quantity]) {
            CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => $quantity]);
        }

        return CartItem::with('product')->get();
    }

    public function test_checkout_costs_groups_items_per_origin_and_sums_packages(): void
    {
        Http::fake([
            '*/calculate/domestic-cost' => Http::response([
                'meta' => ['message' => 'ok', 'code' => 200, 'status' => 'success'],
                'data' => [
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Reguler', 'cost' => 12000, 'etd' => '2-3'],
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'OKE', 'description' => 'OKE', 'cost' => 9000, 'etd' => '3-5'],
                ],
            ]),
        ]);

        $jakarta = Product::factory()->create([
            'title' => 'Kaos Jakarta',
            'weight_grams' => 500,
            'origin_destination_id' => '12645',
            'origin_label' => 'Jakarta Selatan',
        ]);
        $bandung = Product::factory()->create([
            'title' => 'Totebag Bandung',
            'weight_grams' => 1000,
            'origin_destination_id' => '12812',
            'origin_label' => 'Bandung',
        ]);

        $items = $this->makeCartItems([[$jakarta, 1], [$bandung, 2]]);

        $costs = $this->shipping->checkoutCosts('12741', $items);

        $this->assertCount(2, $costs['packages']);

        // Setiap paket memakai layanan termurah OKE 9000 + margin 5000 = 14000.
        $this->assertEquals(28000, $costs['shipping_fee']);
        $this->assertEquals(10000, $costs['shipping_markup']);
        $this->assertEquals(2500, $costs['total_weight']); // 500x1 + 1000x2

        $byOrigin = collect($costs['packages'])->keyBy('origin');

        $this->assertEquals(500, $byOrigin['12645']['weight']);
        $this->assertEquals('Jakarta Selatan', $byOrigin['12645']['origin_label']);
        $this->assertEquals(2000, $byOrigin['12812']['weight']);
        $this->assertSame([['title' => 'Totebag Bandung', 'quantity' => 2]], $byOrigin['12812']['items']);

        // Satu request per kurir per origin group (multi-kurir paralel).
        $sentOrigins = collect(Http::recorded())
            ->map(fn (array $pair) => $pair[0]['origin'])
            ->unique()
            ->values()
            ->all();

        $this->assertEqualsCanonicalizing(['12645', '12812'], $sentOrigins);
    }

    public function test_checkout_costs_falls_back_to_default_origin_for_products_without_origin(): void
    {
        Http::fake([
            '*/calculate/domestic-cost' => Http::response([
                'meta' => ['message' => 'ok', 'code' => 200, 'status' => 'success'],
                'data' => [
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'OKE', 'description' => 'OKE', 'cost' => 9000, 'etd' => '3-5'],
                ],
            ]),
        ]);

        $noOrigin = Product::factory()->create([
            'weight_grams' => 300,
            'origin_destination_id' => null,
            'origin_label' => null,
        ]);

        $items = $this->makeCartItems([[$noOrigin, 1]]);

        $costs = $this->shipping->checkoutCosts('12741', $items);

        $this->assertCount(1, $costs['packages']);
        $this->assertEquals('12645', $costs['packages'][0]['origin']);
        $this->assertNull($costs['packages'][0]['origin_label']);
    }

    public function test_checkout_costs_returns_hemat_and_reguler_options(): void
    {
        Http::fake([
            '*/calculate/domestic-cost' => Http::response([
                'meta' => ['message' => 'ok', 'code' => 200, 'status' => 'success'],
                'data' => [
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 12000, 'etd' => '2-3'],
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'OKE', 'description' => 'OKE', 'cost' => 9000, 'etd' => '3-5'],
                ],
            ]),
        ]);

        $product = Product::factory()->create([
            'weight_grams' => 500,
            'origin_destination_id' => null,
            'origin_label' => null,
        ]);

        $costs = $this->shipping->checkoutCosts('12741', $this->makeCartItems([[$product, 1]]));

        // Hemat: termurah (OKE). Reguler: layanan REG.
        $this->assertEquals(14000, $costs['options']['hemat']['fee']);
        $this->assertEquals('JNE — OKE', $costs['options']['hemat']['label']);
        $this->assertEquals(17000, $costs['options']['reguler']['fee']);
        $this->assertEquals('JNE — REG', $costs['options']['reguler']['label']);

        // Snapshot paket per level merekam detail layanan masing-masing.
        $this->assertEquals('OKE', $costs['options']['hemat']['packages'][0]['service']);
        $this->assertEquals('REG', $costs['options']['reguler']['packages'][0]['service']);
        $this->assertEquals(12000, $costs['options']['reguler']['packages'][0]['original_cost']);

        // Kompatibilitas konsumen lama: default memakai level hemat.
        $this->assertEquals(14000, $costs['shipping_fee']);
        $this->assertEquals('OKE', $costs['packages'][0]['service']);
    }

    public function test_checkout_costs_reguler_uses_second_cheapest_when_no_reg_service(): void
    {
        // Hanya jne yang diberi data; jnt & sicepat sukses tanpa layanan (tidak mempengaruhi hasil).
        Http::fake(function ($request) {
            if (! str_contains($request->url(), '/calculate/domestic-cost')) {
                return Http::response(['meta' => ['code' => 404]], 404);
            }

            if ($request['courier'] !== 'jne') {
                return Http::response(['meta' => ['code' => 200], 'data' => []]);
            }

            return Http::response([
                'meta' => ['message' => 'ok', 'code' => 200, 'status' => 'success'],
                'data' => [
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'CTCYES', 'description' => 'JNE YES', 'cost' => 18000, 'etd' => '1-2'],
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'CTC', 'description' => 'JNE Regular', 'cost' => 12000, 'etd' => '2-3'],
                    ['name' => 'JNE', 'code' => 'jne', 'service' => 'OKE', 'description' => 'OKE', 'cost' => 9000, 'etd' => '3-5'],
                ],
            ]);
        });

        $product = Product::factory()->create([
            'weight_grams' => 500,
            'origin_destination_id' => null,
            'origin_label' => null,
        ]);

        $costs = $this->shipping->checkoutCosts('12741', $this->makeCartItems([[$product, 1]]));

        // Tidak ada layanan bernama REG: reguler memakai termurah kedua (CTC).
        $this->assertEquals(14000, $costs['options']['hemat']['fee']);
        $this->assertEquals('OKE', $costs['options']['hemat']['packages'][0]['service']);
        $this->assertEquals(17000, $costs['options']['reguler']['fee']);
        $this->assertEquals('CTC', $costs['options']['reguler']['packages'][0]['service']);
    }

    public function test_checkout_costs_flattens_multi_courier_response_and_picks_best_per_level(): void
    {
        // Format multi-kurir Komerce: satu request per kurir (paralel), respons berisi
        // grup layanan milik kurir tersebut. SiCepat disimulasikan gagal dan harus dilewati.
        Http::fake(function ($request) {
            if (! str_contains($request->url(), '/calculate/domestic-cost')) {
                return Http::response(['meta' => ['code' => 404]], 404);
            }

            if ($request['courier'] === 'sicepat') {
                return Http::response(['meta' => ['code' => 500]], 500);
            }

            $groups = [
                'jne' => [
                    'code' => 'jne',
                    'name' => 'Jalur Nugraha Ekakurir (JNE)',
                    'results' => [
                        ['service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 12000, 'etd' => '2-3'],
                        ['service' => 'OKE', 'description' => 'OKE', 'cost' => 10000, 'etd' => '3-5'],
                    ],
                ],
                'jnt' => [
                    'code' => 'jnt',
                    'name' => 'J&T Express',
                    'results' => [
                        ['service' => 'EZ', 'description' => 'Economy Express', 'cost' => 8000, 'etd' => '2-3'],
                        ['service' => 'REG', 'description' => 'Reguler JNT', 'cost' => 11000, 'etd' => '3-4'],
                    ],
                ],
            ];

            return Http::response([
                'meta' => ['message' => 'ok', 'code' => 200, 'status' => 'success'],
                'data' => [$groups[$request['courier']]],
            ]);
        });

        $product = Product::factory()->create([
            'weight_grams' => 500,
            'origin_destination_id' => null,
            'origin_label' => null,
        ]);

        $costs = $this->shipping->checkoutCosts('12741', $this->makeCartItems([[$product, 1]]));

        // Payload per request memuat SATU kurir saja; ketiga kurir di-request.
        $requestedCouriers = collect(Http::recorded())
            ->map(fn (array $pair) => $pair[0]['courier'])
            ->unique()
            ->values()
            ->all();

        $this->assertEqualsCanonicalizing(['jne', 'jnt', 'sicepat'], $requestedCouriers);

        // Hemat lintas kurir: JNT EZ termurah dari gabungan JNE + JNT (SiCepat gagal, dilewati).
        $hemat = $costs['options']['hemat'];
        $this->assertEquals(13000, $hemat['fee']); // JNT EZ 8000 + margin 5000
        $this->assertEquals('JNT — EZ', $hemat['label']);
        $this->assertEquals('JNT', $hemat['packages'][0]['courier']);
        $this->assertEquals('EZ', $hemat['packages'][0]['service']);

        // Reguler lintas kurir: layanan REG pertama pada hasil sort gabungan = JNT REG.
        $reguler = $costs['options']['reguler'];
        $this->assertEquals(16000, $reguler['fee']); // JNT REG 11000 + margin 5000
        $this->assertEquals('JNT — REG', $reguler['label']);
    }

    public function test_checkout_costs_falls_back_when_all_couriers_fail(): void
    {
        Http::fake([
            '*/calculate/domestic-cost' => Http::response(['meta' => ['code' => 500]], 500),
        ]);

        $product = Product::factory()->create([
            'weight_grams' => 500,
            'origin_destination_id' => null,
            'origin_label' => null,
        ]);

        $costs = $this->shipping->checkoutCosts('12741', $this->makeCartItems([[$product, 1]]));

        // Semua kurir gagal: jatuh ke fallback ongkir flat (15000 + margin 5000).
        $this->assertTrue($this->shipping->wasFallbackUsed());

        $hemat = $costs['options']['hemat'];
        $this->assertEquals(20000, $hemat['fee']);
        $this->assertSame('Default', $hemat['packages'][0]['service']);
        $this->assertEquals(20000, $costs['options']['reguler']['fee']);
    }
}
