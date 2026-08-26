<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ShippingService
{
    protected string $apiKey;

    protected string $baseUrl;

    protected bool $mock = false;

    protected bool $usedFallback = false;

    public function __construct(?bool $forceMock = null)
    {
        // Prioritize services.rajaongkir config as requested
        $this->apiKey = (string) config('services.rajaongkir.api_key', config('rajaongkir.api_key', ''));
        $this->baseUrl = rtrim((string) config('services.rajaongkir.base_url', config('rajaongkir.base_url', '')), '/');

        // Run in mock mode if API key is empty or if we are running tests.
        // Tests may force the live code path (with Http::fake) via new ShippingService(forceMock: false).
        $this->mock = $forceMock ?? ($this->apiKey === '' || app()->environment('testing'));
    }

    public function isMock(): bool
    {
        return $this->mock || $this->usedFallback;
    }

    public function wasFallbackUsed(): bool
    {
        return $this->usedFallback;
    }

    /**
     * Komerce RajaOngkir: GET destination/domestic-destination?search={keyword}
     * Mencari destinasi domestik (kecamatan/kelurahan) berdasarkan kata kunci.
     */
    public function searchDestinations(string $keyword): array
    {
        $keyword = trim($keyword);

        if ($keyword === '') {
            return [];
        }

        $cacheKey = 'rajaongkir.destinations.'.md5(mb_strtolower($keyword));
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $destinations = $this->fetchDestinations($keyword);

        if ($destinations === null) {
            // Jangan cache hasil fallback agar API dicoba lagi setelah pulih.
            return $this->mockDestinations($keyword);
        }

        Cache::forever($cacheKey, $destinations);

        return $destinations;
    }

    protected function fetchDestinations(string $keyword): ?array
    {
        if ($this->mock) {
            return $this->mockDestinations($keyword);
        }

        try {
            $response = Http::withHeaders(['key' => $this->apiKey])
                ->timeout(5)
                ->retry(2, 100)
                ->get($this->baseUrl.'/destination/domestic-destination', [
                    'search' => $keyword,
                    'limit' => 15,
                    'offset' => 0,
                ]);

            if ($response->failed()) {
                $this->usedFallback = true;
                Log::error('RajaOngkir API Error: '.$response->status().' | Response: '.$response->body());

                return null;
            }

            return collect($response->json('data') ?? [])->map(fn ($row) => [
                'id' => (string) ($row['id'] ?? ''),
                'label' => (string) ($row['label'] ?? ''),
                'province_name' => (string) ($row['province_name'] ?? ''),
                'city_name' => (string) ($row['city_name'] ?? ''),
                'district_name' => (string) ($row['district_name'] ?? ''),
                'subdistrict_name' => (string) ($row['subdistrict_name'] ?? ''),
                'zip_code' => (string) ($row['zip_code'] ?? ''),
            ])->values()->all();
        } catch (\Throwable $e) {
            $this->usedFallback = true;
            Log::error('RajaOngkir API Error: '.$e->getMessage().' | Response: '.($e instanceof RequestException ? $e->response->body() : 'No response'));

            return null;
        }
    }

    /**
     * Origin default toko: setting admin, lalu config services.rajaongkir.origin_city_id.
     * Dipakai sebagai fallback untuk produk tanpa origin_destination_id.
     */
    public function defaultOrigin(): ?string
    {
        $origin = setting('shipping_origin_city_id')
            ?? config('services.rajaongkir.origin_city_id')
            ?? config('rajaongkir.origin_city_id');

        return filled($origin) ? (string) $origin : null;
    }

    public function resolveOrigin(): string
    {
        $origin = $this->defaultOrigin();

        if (blank($origin)) {
            throw new RuntimeException('Kota asal pengiriman belum diatur.');
        }

        return $origin;
    }

    public function calculateCost(string $origin, string $destination, int $weight, string $courier): array
    {
        $markup = (int) setting('shipping_markup_value', 0);

        $cacheKey = 'rajaongkir.cost.'.md5("{$origin}-{$destination}-{$weight}-{$courier}");
        $services = Cache::get($cacheKey);

        if (! is_array($services)) {
            try {
                $services = $this->fetchMergedServices($origin, $destination, $weight, $courier);
            } catch (RuntimeException) {
                // Semua kurir gagal: gunakan data tiruan agar alur tetap berjalan.
                $services = null;
            }

            if ($services === null) {
                // Jangan cache hasil fallback agar API dicoba lagi setelah pulih.
                $this->usedFallback = true;

                $services = $this->mockCosts($courier);
            } else {
                Cache::put($cacheKey, $services, now()->addDay());
            }
        }

        return [
            'origin' => $origin,
            'destination' => $destination,
            'weight' => $weight,
            'courier' => strtoupper($courier),
            'markup' => $markup,
            'options' => $this->mapServiceOptions($services, $courier),
        ];
    }

    /**
     * Petakan list layanan mentah Komerce menjadi opsi ongkir dengan markup admin.
     */
    protected function mapServiceOptions(array $services, string $courier): array
    {
        $markup = (int) setting('shipping_markup_value', 0);

        return collect($services)->map(fn ($service) => [
            'courier' => strtoupper((string) ($service['code'] ?? $courier)),
            'service' => $service['service'] ?? null,
            'description' => $service['description'] ?? null,
            'etd' => $service['etd'] ?? null,
            'original_cost' => (int) ($service['cost'] ?? 0),
            'final_cost' => (int) ($service['cost'] ?? 0) + $markup,
            'markup' => $markup,
        ])->values()->all();
    }

    /**
     * Ongkos kirim standar dari origin default toko ke tujuan (ID destinasi Komerce).
     */
    public function standardCost(string $destinationId, int $weight): array
    {
        return $this->standardCostFromOrigin($this->resolveOrigin(), $destinationId, $weight);
    }

    /**
     * Ongkos kirim standar (layanan termurah) dari origin tertentu ke tujuan.
     */
    public function standardCostFromOrigin(string $origin, string $destinationId, int $weight): array
    {
        return $this->costOptionsFromOrigin($origin, $destinationId, $weight)[0];
    }

    /**
     * Semua opsi layanan ongkir dari origin tertentu ke tujuan, terurut dari termurah.
     * Memakai fallback ongkir flat saat API gagal agar checkout tidak crash.
     */
    protected function costOptionsFromOrigin(string $origin, string $destinationId, int $weight): array
    {
        $courier = (string) config('services.rajaongkir.default_courier', config('rajaongkir.default_courier', 'jne,jnt,sicepat'));

        try {
            // Panggil fetcher langsung (bukan calculateCost) agar total kegagalan kurir
            // tidak diubah menjadi data mock, melainkan masuk ke fallback ongkir flat.
            $services = $this->fetchMergedServices($origin, $destinationId, $weight, $courier);

            if ($services === []) {
                throw new RuntimeException('Tidak ada layanan pengiriman standar tersedia untuk tujuan ini.');
            }

            $options = collect($this->mapServiceOptions($services, $courier))
                ->sortBy('final_cost')
                ->values();

            return $options->all();
        } catch (\Throwable $e) {
            $this->usedFallback = true;
            Log::error('RajaOngkir API Error (standardCost fallback used): '.$e->getMessage().' | Response: '.($e instanceof RequestException ? $e->response->body() : 'No response'));

            $markup = (int) setting('shipping_markup_value', 0);

            return [[
                'courier' => strtoupper(explode(',', $courier)[0]),
                'service' => 'Default',
                'description' => 'Estimasi standar (Fallback)',
                'etd' => '3-5',
                'original_cost' => 15000,
                'final_cost' => 15000 + $markup,
                'markup' => $markup,
            ]];
        }
    }

    /**
     * Hitung ongkir checkout multi-origin dengan dua level layanan global:
     * "hemat" (layanan termurah per paket) dan "reguler" (layanan REG per paket,
     * atau termurah kedua jika tidak ada layanan REG).
     * Item keranjang dikelompokkan per origin produknya (produk tanpa origin memakai
     * origin default toko); setiap kelompok dihitung sebagai satu paket ongkir.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\CartItem>  $items
     * @return array{packages: array<int, array<string, mixed>>, total_weight: int, shipping_fee: int, shipping_markup: int, options: array<string, array{fee: int, label: string, packages: array<int, array<string, mixed>>}>}
     */
    public function checkoutCosts(string $destinationId, Collection $items): array
    {
        // Produk digital tidak dikirim fisik: keluarkan dari perhitungan ongkir.
        $items = $items->filter(fn ($item) => ! $item->product->isDigital())->values();

        $defaultOrigin = $this->resolveOrigin();

        $groups = [];

        foreach ($items->groupBy(fn ($item) => (string) ($item->product->origin_destination_id ?: '')) as $originKey => $groupItems) {
            // Produk tanpa origin_destination_id digabung ke satu paket origin default.
            $origin = $originKey !== '' ? $originKey : $defaultOrigin;

            $weight = max(1, (int) $groupItems->sum(
                fn ($item) => ($item->product->weight_grams ?? 0) * $item->quantity
            ));

            $options = collect($this->costOptionsFromOrigin($origin, $destinationId, $weight));

            // Hemat: termurah. Reguler: layanan REG; jika tidak ada, pakai termurah kedua.
            $hemat = $options->first();
            $reguler = $options->first(fn ($option) => str_contains(strtoupper((string) $option['service']), 'REG'))
                ?? $options->get(1)
                ?? $hemat;

            $groups[] = [
                'origin' => $origin,
                'origin_label' => $groupItems->first()->product->origin_label,
                'weight' => $weight,
                'items' => $groupItems->map(fn ($item) => [
                    'title' => (string) $item->product->title,
                    'quantity' => (int) $item->quantity,
                ])->values()->all(),
                'levels' => ['hemat' => $hemat, 'reguler' => $reguler],
            ];
        }

        $buildPackages = fn (string $level): array => collect($groups)->map(fn (array $group) => [
            'origin' => $group['origin'],
            'origin_label' => $group['origin_label'],
            'weight' => $group['weight'],
            'courier' => strtoupper((string) $group['levels'][$level]['courier']),
            'service' => $group['levels'][$level]['service'],
            'etd' => $group['levels'][$level]['etd'],
            'original_cost' => (int) $group['levels'][$level]['original_cost'],
            'markup' => (int) $group['levels'][$level]['markup'],
            'final_cost' => (int) $group['levels'][$level]['final_cost'],
            'items' => $group['items'],
        ])->values()->all();

        $buildOption = fn (array $packages): array => [
            'fee' => (int) array_sum(array_column($packages, 'final_cost')),
            'label' => collect($packages)
                ->map(fn (array $package) => strtoupper($package['courier']).' — '.$package['service'])
                ->unique()
                ->implode(' + '),
            'packages' => $packages,
        ];

        $hematPackages = $buildPackages('hemat');
        $regulerPackages = $buildPackages('reguler');

        return [
            // Kompatibilitas konsumen lama: nilai default memakai level hemat.
            'packages' => $hematPackages,
            'total_weight' => (int) array_sum(array_column($hematPackages, 'weight')),
            'shipping_fee' => (int) array_sum(array_column($hematPackages, 'final_cost')),
            'shipping_markup' => (int) array_sum(array_column($hematPackages, 'markup')),
            'options' => [
                'hemat' => $buildOption($hematPackages),
                'reguler' => $buildOption($regulerPackages),
            ],
        ];
    }

    /**
     * Komerce RajaOngkir: POST calculate/domestic-cost (origin & destination = ID destinasi).
     * Komerce hanya menerima satu kurir per request, sehingga daftar kurir dipisah dan
     * dihitung paralel via Http::pool; hasil kurir yang berhasil digabungkan menjadi
     * satu list layanan ter-flatten. Kurir yang gagal dilewati; jika SEMUA gagal maka
     * RuntimeException dilempar agar pemanggil masuk ke jalur fallback masing-masing.
     */
    protected function fetchMergedServices(string $origin, string $destination, int $weight, string $courier): array
    {
        if ($this->mock) {
            return $this->mockCosts($courier);
        }

        if (empty($origin) || empty($destination)) {
            throw new \Exception("Origin ID atau Destination ID tidak valid (kosong).");
        }

        $couriers = array_values(array_filter(array_map('trim', explode(',', strtolower($courier)))));

        $data = [];
        $responses = [];

        try {
            $responses = Http::pool(function (Pool $pool) use ($couriers, $origin, $destination, $weight) {
                $requests = [];

                foreach ($couriers as $code) {
                    Log::info('Payload Hitung Ongkir:', ['origin' => $origin, 'destination' => $destination, 'weight' => $weight, 'courier' => $code]);

                    $requests[$code] = $pool
                        ->withHeaders(['key' => $this->apiKey])
                        ->asForm()
                        ->timeout(5)
                        ->retry(2, 100)
                        ->post($this->baseUrl.'/calculate/domestic-cost', [
                            'origin' => (string) $origin,
                            'destination' => (string) $destination,
                            'weight' => (int) $weight,
                            // Komerce mewajibkan SATU nama kurir per request.
                            'courier' => $code,
                        ]);
                }

                return $requests;
            });
        } catch (\Throwable $e) {
            // Kegagalan menyiapkan/menjalankan pool diperlakukan seperti semua kurir gagal.
            Log::error('RajaOngkir API Error: '.$e->getMessage().' | Response: No response');
        }

        foreach ($responses as $code => $response) {
            // Kurir yang gagal/limit dilewati agar kurir lain tetap dipakai.
            if (! $response instanceof Response || $response->failed()) {
                Log::error('RajaOngkir API Error ['.$code.']: '.($response instanceof Response
                    ? $response->status().' | Response: '.$response->body()
                    : $response->getMessage()));

                continue;
            }

            $data = array_merge($data, (array) ($response->json('data') ?? []));
        }

        if ($data === []) {
            // Semua kurir gagal/limit: lempar exception agar pemanggil masuk ke
            // fallback ongkir flat, bukan diam-diam memakai hasil kosong.
            $this->usedFallback = true;

            throw new RuntimeException('Semua kurir gagal dihitung oleh RajaOngkir/Komerce.');
        }

        return $this->flattenCourierServices($data);
    }

    /**
     * Response calculate/domestic-cost berupa list layanan langsung untuk satu kurir,
     * atau array grup per kurir saat beberapa kurir diminta sekaligus (mis. "jne,jnt,sicepat"):
     * setiap elemen memuat kode kurir beserta daftar layanannya di key results/costs/services.
     * Method ini meratakannya menjadi satu list layanan dengan kode kurir masing-masing.
     */
    protected function flattenCourierServices(array $data): array
    {
        $services = [];

        foreach ($data as $row) {
            if (! is_array($row)) {
                continue;
            }

            $group = $row['results'] ?? $row['costs'] ?? $row['services'] ?? null;

            if (is_array($group)) {
                foreach ($group as $item) {
                    if (is_array($item)) {
                        $services[] = $this->mapServiceRow($item, $row);
                    }
                }

                continue;
            }

            $services[] = $this->mapServiceRow($row, null);
        }

        return $services;
    }

    /**
     * Petakan satu baris layanan; kode/nama kurir diambil dari grup induk jika baris tidak memilikinya.
     * Mendukung juga gaya cost bertingkat ala RajaOngkir lama: "cost": [{"value": 9000, "etd": "2-3"}].
     */
    protected function mapServiceRow(array $service, ?array $group): array
    {
        $costEntry = $service['cost'][0] ?? null;

        if (is_array($costEntry)) {
            $cost = (int) ($costEntry['value'] ?? 0);
            $etd = $service['etd'] ?? ($costEntry['etd'] ?? null);
        } else {
            $cost = (int) ($service['cost'] ?? 0);
            $etd = $service['etd'] ?? null;
        }

        return [
            'name' => (string) ($service['name'] ?? $group['name'] ?? ''),
            'code' => (string) ($service['code'] ?? $group['code'] ?? ''),
            'service' => (string) ($service['service'] ?? ''),
            'description' => (string) ($service['description'] ?? ''),
            'cost' => $cost,
            'etd' => $etd,
        ];
    }

    /**
     * Data destinasi tiruan (format identik dengan response Komerce) untuk mode mock/fallback.
     */
    protected function mockDestinations(string $keyword): array
    {
        $rows = [
            ['id' => '12504', 'label' => 'GAMBIR, GAMBIR, KOTA ADM. JAKARTA PUSAT, DKI JAKARTA, 10110', 'subdistrict_name' => 'GAMBIR', 'district_name' => 'GAMBIR', 'city_name' => 'KOTA ADM. JAKARTA PUSAT', 'province_name' => 'DKI JAKARTA', 'zip_code' => '10110'],
            ['id' => '12638', 'label' => 'KEBAYORAN LAMA UTARA, KEBAYORAN LAMA, KOTA ADM. JAKARTA SELATAN, DKI JAKARTA, 12240', 'subdistrict_name' => 'KEBAYORAN LAMA UTARA', 'district_name' => 'KEBAYORAN LAMA', 'city_name' => 'KOTA ADM. JAKARTA SELATAN', 'province_name' => 'DKI JAKARTA', 'zip_code' => '12240'],
            ['id' => '12645', 'label' => 'PALMERAH, KEBAYORAN BARU, KOTA ADM. JAKARTA SELATAN, DKI JAKARTA, 12170', 'subdistrict_name' => 'PALMERAH', 'district_name' => 'KEBAYORAN BARU', 'city_name' => 'KOTA ADM. JAKARTA SELATAN', 'province_name' => 'DKI JAKARTA', 'zip_code' => '12170'],
            ['id' => '12741', 'label' => 'SELONG, SELAPARANG, KOTA MATARAM, NUSA TENGGARA BARAT, 83115', 'subdistrict_name' => 'SELONG', 'district_name' => 'SELAPARANG', 'city_name' => 'KOTA MATARAM', 'province_name' => 'NUSA TENGGARA BARAT', 'zip_code' => '83115'],
            ['id' => '12812', 'label' => 'SUKAJADI, SUKAJADI, KOTA BANDUNG, JAWA BARAT, 40162', 'subdistrict_name' => 'SUKAJADI', 'district_name' => 'SUKAJADI', 'city_name' => 'KOTA BANDUNG', 'province_name' => 'JAWA BARAT', 'zip_code' => '40162'],
        ];

        $needle = mb_strtolower($keyword);

        return array_values(array_filter($rows, function ($row) use ($needle) {
            return str_contains(mb_strtolower($row['label']), $needle);
        }));
    }

    /**
     * Layanan ongkir tiruan (format flat identik dengan response calculate/domestic-cost).
     */
    protected function mockCosts(string $courier): array
    {
        $rows = [
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'CTC', 'description' => 'JNE Regular', 'cost' => 12000, 'etd' => '2-3'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'CTCYES', 'description' => 'JNE YES', 'cost' => 18000, 'etd' => '1-2'],
            ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'OKE', 'description' => 'JNE OKE', 'cost' => 9000, 'etd' => '3-5'],
            ['name' => 'Citra Van Titipan Kilat (TIKI)', 'code' => 'tiki', 'service' => 'ECO', 'description' => 'TIKI Economy', 'cost' => 11000, 'etd' => '3-5'],
            ['name' => 'Citra Van Titipan Kilat (TIKI)', 'code' => 'tiki', 'service' => 'REG', 'description' => 'TIKI Regular', 'cost' => 15000, 'etd' => '2-3'],
            ['name' => 'POS Indonesia (POS)', 'code' => 'pos', 'service' => 'Pos Reguler', 'description' => 'POS Express', 'cost' => 13000, 'etd' => '2-4'],
        ];

        // Kurir bisa berupa beberapa nilai sekaligus, mis. "jne,jnt,sicepat".
        $requested = collect(explode(',', strtolower($courier)))->map(fn ($code) => trim($code));

        return array_values(array_filter($rows, fn ($row) => $requested->contains($row['code'])));
    }
}
