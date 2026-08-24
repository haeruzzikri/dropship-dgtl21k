<?php

namespace Tests\Feature;

use App\Models\Discount;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_admin_products(): void
    {
        $this->get('/admin/products')->assertRedirect(route('admin.login'));
    }

    public function test_customer_cannot_access_admin_products(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/admin/products')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_product_with_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post('/admin/products', [
            'title' => 'Headset Bluetooth Pro',
            'description' => 'Headset nirkabel kualitas premium.',
            'price' => 150000,
            'original_price' => 200000,
            'stock' => 10,
            'weight_grams' => 250,
            'is_active' => 1,
            'image' => UploadedFile::fake()->image('headset.jpg'),
        ]);

        $response->assertRedirect(route('admin.products.index'));

        $product = Product::where('title', 'Headset Bluetooth Pro')->first();
        $this->assertNotNull($product);
        $this->assertEquals('headset-bluetooth-pro', $product->slug);
        $this->assertTrue($product->is_active);
        $this->assertNotNull($product->image);
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_admin_can_update_and_delete_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create();

        $this->actingAs($admin)->put("/admin/products/{$product->id}", [
            'title' => 'Judul Baru',
            'description' => $product->description,
            'price' => 99000,
            'original_price' => $product->original_price,
            'stock' => $product->stock,
            'weight_grams' => $product->weight_grams,
            'is_active' => 0,
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'title' => 'Judul Baru',
            'is_active' => 0,
        ]);

        $this->actingAs($admin)->delete("/admin/products/{$product->id}")
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_validation_rejects_invalid_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from('/admin/products/create')
            ->post('/admin/products', [
                'title' => '',
                'description' => '',
                'price' => -5,
                'stock' => -1,
                'weight_grams' => 0,
            ])
            ->assertSessionHasErrors(['title', 'description', 'price', 'stock', 'weight_grams']);
    }

    public function test_admin_can_create_product_with_supplier_origin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post('/admin/products', [
            'title' => 'Totebag Bandung',
            'description' => 'Totebag kanvas dari supplier Bandung.',
            'price' => 79000,
            'stock' => 20,
            'weight_grams' => 400,
            'origin_destination_id' => '12812',
            'origin_label' => 'KOTA BANDUNG',
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'title' => 'Totebag Bandung',
            'origin_destination_id' => '12812',
            'origin_label' => 'KOTA BANDUNG',
        ]);
    }

    public function test_admin_can_update_and_clear_product_origin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::factory()->create([
            'origin_destination_id' => '12645',
            'origin_label' => 'Jakarta Selatan',
        ]);

        // Update origin ke supplier lain.
        $this->actingAs($admin)->put("/admin/products/{$product->id}", [
            'title' => $product->title,
            'description' => $product->description,
            'price' => $product->price,
            'original_price' => $product->original_price,
            'stock' => $product->stock,
            'weight_grams' => $product->weight_grams,
            'origin_destination_id' => '12812',
            'origin_label' => 'Bandung',
            'is_active' => 1,
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'origin_destination_id' => '12812',
            'origin_label' => 'Bandung',
        ]);

        // Kosongkan origin → produk kembali memakai origin default toko.
        $this->actingAs($admin)->put("/admin/products/{$product->id}", [
            'title' => $product->title,
            'description' => $product->description,
            'price' => $product->price,
            'original_price' => $product->original_price,
            'stock' => $product->stock,
            'weight_grams' => $product->weight_grams,
            'origin_destination_id' => '',
            'origin_label' => '',
            'is_active' => 1,
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'origin_destination_id' => null,
            'origin_label' => null,
        ]);
    }

    public function test_admin_can_manage_discounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/admin/discounts', [
            'code' => 'HEMA25',
            'type' => 'percentage',
            'value' => 25,
            'min_order_amount' => 100000,
            'usage_limit' => 100,
            'is_active' => 1,
        ])->assertRedirect(route('admin.discounts.index'));

        $this->assertDatabaseHas('discounts', ['code' => 'HEMA25', 'type' => 'percentage']);

        $discount = Discount::where('code', 'HEMA25')->first();

        $this->actingAs($admin)->put("/admin/discounts/{$discount->id}", [
            'code' => 'HEMA30',
            'type' => 'percentage',
            'value' => 30,
            'is_active' => 0,
        ])->assertRedirect(route('admin.discounts.index'));

        $this->assertDatabaseHas('discounts', ['code' => 'HEMA30', 'is_active' => 0]);

        $this->actingAs($admin)->delete("/admin/discounts/{$discount->id}")
            ->assertRedirect(route('admin.discounts.index'));

        $this->assertDatabaseMissing('discounts', ['code' => 'HEMA30']);
    }

    public function test_discount_validation_rejects_duplicate_code_and_invalid_percentage(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Discount::factory()->create(['code' => 'ADA10']);

        $this->actingAs($admin)
            ->from('/admin/discounts/create')
            ->post('/admin/discounts', [
                'code' => 'ADA10',
                'type' => 'percentage',
                'value' => 150,
            ])
            ->assertSessionHasErrors(['code', 'value']);
    }
}
