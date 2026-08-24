<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin Utama',
            'email' => 'admin@dropship.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        User::factory()->create([
            'name' => 'Test Customer',
            'email' => 'customer@dropship.test',
            'role' => 'customer',
        ]);

        Setting::query()->upsert([
            ['key' => 'shipping_markup_value', 'value' => '5000'],
            ['key' => 'shipping_origin_city_id', 'value' => '12645'],
        ], ['key'], ['value']);

        // Kategori default untuk tab filter katalog customer.
        $categories = collect(['Elektronik', 'Digital', 'Pakaian', 'Aksesori'])
            ->mapWithKeys(fn (string $name) => [
                str()->slug($name) => Category::create(['name' => $name, 'slug' => str()->slug($name)]),
            ]);

        $elektronik = $categories['elektronik'];
        $digital = $categories['digital'];
        $pakaian = $categories['pakaian'];
        $aksesori = $categories['aksesori'];

        // Produk contoh dengan origin supplier berbeda (multi-origin dropship).
        $products = [
            [
                'title' => 'Headset Bluetooth Pro',
                'slug' => 'headset-bluetooth-pro',
                'description' => 'Headset TWS dengan ANC aktif, baterai 30 jam, dan Bluetooth 5.3.',
                'price' => 249000,
                'original_price' => 329000,
                'stock' => 40,
                'weight_grams' => 300,
                'origin_destination_id' => '12645',
                'origin_label' => 'Jakarta Selatan',
                'category_id' => $elektronik->id,
            ],
            [
                'title' => 'Kaos Polos Premium',
                'slug' => 'kaos-polos-premium',
                'description' => 'Kaos katun combed 30s, jahitan rapi.',
                'price' => 99000,
                'original_price' => 149000,
                'stock' => 50,
                'weight_grams' => 250,
                'origin_destination_id' => '12645',
                'origin_label' => 'Jakarta Selatan',
                'category_id' => $pakaian->id,
            ],
            [
                'title' => 'Totebag Kanvas',
                'slug' => 'totebag-kanvas',
                'description' => 'Totebag kanvas tebal 12oz, cocok untuk daily use.',
                'price' => 79000,
                'stock' => 30,
                'weight_grams' => 400,
                'origin_destination_id' => '12812',
                'origin_label' => 'Bandung',
                'category_id' => $aksesori->id,
            ],
            [
                'title' => 'Smartwatch Fit Series 5',
                'slug' => 'smartwatch-fit-series-5',
                'description' => 'Jam pintar dengan monitor detak jantung, spo2, dan tahan air IP68.',
                'price' => 355000,
                'original_price' => 450000,
                'stock' => 25,
                'weight_grams' => 200,
                'origin_destination_id' => '12812',
                'origin_label' => 'Bandung',
                'category_id' => $elektronik->id,
            ],
            [
                'title' => 'Powerbank 10000mAh Slim',
                'slug' => 'powerbank-10000mah-slim',
                'description' => 'Powerbank tipis dengan fast charging 22.5W dan dua port USB.',
                'price' => 159000,
                'stock' => 60,
                'weight_grams' => 350,
                'origin_destination_id' => '15192',
                'origin_label' => 'Surabaya',
                'category_id' => $elektronik->id,
            ],
            [
                'title' => 'Botol Minum Stainless 750ml',
                'slug' => 'botol-minum-stainless-750ml',
                'description' => 'Botol tahan panas/dingin hingga 12 jam, material food grade.',
                'price' => 89000,
                'original_price' => 120000,
                'stock' => 45,
                'weight_grams' => 500,
                'origin_destination_id' => '15192',
                'origin_label' => 'Surabaya',
                'category_id' => $aksesori->id,
            ],
            [
                'title' => 'Template Canva UMKM',
                'slug' => 'template-canva-umkm',
                'description' => 'Paket 120 template desain sosial media siap pakai untuk usaha kecil (produk digital).',
                'price' => 35000,
                'original_price' => 75000,
                'stock' => 999,
                'weight_grams' => 1,
                'origin_destination_id' => '12645',
                'origin_label' => 'Jakarta Selatan',
                'category_id' => $digital->id,
            ],
        ];

        foreach ($products as $product) {
            Product::factory()->create($product);
        }

        Setting::forgetCache();
    }
}
