<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryAndGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Produk Uji',
            'description' => 'Deskripsi produk uji.',
            'price' => 100000,
            'stock' => 10,
            'weight_grams' => 200,
            'is_active' => 1,
        ], $overrides);
    }

    // ===== KATEGORI =====

    public function test_category_has_products_relation(): void
    {
        $category = Category::create(['name' => 'Elektronik', 'slug' => 'elektronik']);
        $product = Product::factory()->for($category)->create();

        $this->assertTrue($category->products->contains($product));
        $this->assertSame($category->id, $product->category->id);
    }

    public function test_admin_can_create_update_and_delete_category(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/admin/categories', ['name' => 'Elektronik'])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('status');

        $category = Category::where('slug', 'elektronik')->first();
        $this->assertNotNull($category);

        // Slug unik otomatis saat nama duplikat.
        $this->actingAs($admin)->post('/admin/categories', ['name' => 'Elektronik'])
            ->assertRedirect(route('admin.categories.index'));
        $this->assertSame(2, Category::count());

        $this->actingAs($admin)->put("/admin/categories/{$category->id}", ['name' => 'Elektronik Rumahan'])
            ->assertRedirect(route('admin.categories.index'));
        $this->assertSame('Elektronik Rumahan', $category->fresh()->name);

        $this->actingAs($admin)->delete("/admin/categories/{$category->id}")
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_product_form_can_assign_category(): void
    {
        Storage::fake('public');
        $admin = $this->makeAdmin();
        $category = Category::create(['name' => 'Digital', 'slug' => 'digital']);

        $this->actingAs($admin)
            ->post('/admin/products', $this->validPayload(['category_id' => $category->id]))
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('title', 'Produk Uji')->first();
        $this->assertSame($category->id, $product->category_id);

        // Kategori dapat dikosongkan kembali.
        $this->actingAs($admin)
            ->put("/admin/products/{$product->id}", $this->validPayload(['category_id' => '', 'title' => 'Produk Uji']))
            ->assertRedirect(route('admin.products.index'));
        $this->assertNull($product->fresh()->category_id);
    }

    // ===== FILTER KATALOG =====

    public function test_catalog_shows_all_products_by_default(): void
    {
        $elektronik = Category::create(['name' => 'Elektronik', 'slug' => 'elektronik']);
        $pakaian = Category::create(['name' => 'Pakaian', 'slug' => 'pakaian']);

        Product::factory()->for($elektronik)->create(['title' => 'Headset Pro', 'is_active' => true]);
        Product::factory()->for($pakaian)->create(['title' => 'Kaos Katun', 'is_active' => true]);

        $response = $this->get('/catalog');

        $response->assertOk()
            ->assertSee('Headset Pro')
            ->assertSee('Kaos Katun')
            ->assertSee('Semua')
            ->assertSee('Elektronik')
            ->assertSee('Pakaian');
    }

    public function test_catalog_filters_products_by_category_tab(): void
    {
        $elektronik = Category::create(['name' => 'Elektronik', 'slug' => 'elektronik']);
        $pakaian = Category::create(['name' => 'Pakaian', 'slug' => 'pakaian']);

        Product::factory()->for($elektronik)->create(['title' => 'Headset Pro', 'is_active' => true]);
        Product::factory()->for($pakaian)->create(['title' => 'Kaos Katun', 'is_active' => true]);

        $this->get('/catalog?category=elektronik')
            ->assertOk()
            ->assertSee('Headset Pro')
            ->assertDontSee('Kaos Katun');

        $this->get('/catalog?category=pakaian')
            ->assertOk()
            ->assertSee('Kaos Katun')
            ->assertDontSee('Headset Pro');
    }

    // ===== MULTI-GAMBAR =====

    public function test_admin_can_upload_multiple_images_and_main_image_is_synced(): void
    {
        Storage::fake('public');
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/admin/products', $this->validPayload([
            'images' => [
                UploadedFile::fake()->image('utama.jpg'),
                UploadedFile::fake()->image('kedua.jpg'),
                UploadedFile::fake()->image('ketiga.jpg'),
            ],
        ]))->assertRedirect(route('admin.products.index'));

        $product = Product::where('title', 'Produk Uji')->first();

        $this->assertCount(3, $product->gallery);
        $this->assertNotNull($product->image);
        $this->assertSame($product->image, $product->gallery->first()->image_path);

        $product->gallery->each(fn (ProductImage $image) => Storage::disk('public')->assertExists($image->image_path));

        // Halaman detail menampilkan galeri + thumbnail.
        $this->get("/catalog/{$product->slug}")
            ->assertOk()
            ->assertSee('gallery-main')
            ->assertSee('gallery-thumb');
    }

    public function test_gallery_is_limited_to_four_images(): void
    {
        Storage::fake('public');
        $admin = $this->makeAdmin();

        // Validasi menolak lebih dari 4 file sekaligus.
        $this->actingAs($admin)->post('/admin/products', $this->validPayload([
            'images' => [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
                UploadedFile::fake()->image('c.jpg'),
                UploadedFile::fake()->image('d.jpg'),
                UploadedFile::fake()->image('e.jpg'),
            ],
        ]))->assertSessionHasErrors('images');

        // Upload bertahap berhenti di 4 slot.
        $this->actingAs($admin)->post('/admin/products', $this->validPayload([
            'images' => [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
            ],
        ]))->assertRedirect(route('admin.products.index'));

        $product = Product::where('title', 'Produk Uji')->first();

        $this->actingAs($admin)->put("/admin/products/{$product->id}", [
            ...$this->validPayload(['title' => 'Produk Uji']),
            'images' => [
                UploadedFile::fake()->image('c.jpg'),
                UploadedFile::fake()->image('d.jpg'),
            ],
        ])->assertRedirect(route('admin.products.index'));

        $this->assertCount(4, $product->fresh()->gallery);

        // Slot penuh: upload tambahan ditolak validasi.
        $this->actingAs($admin)->from("/admin/products/{$product->id}/edit")->put("/admin/products/{$product->id}", [
            ...$this->validPayload(['title' => 'Produk Uji']),
            'images' => [UploadedFile::fake()->image('e.jpg')],
        ])->assertSessionHasErrors('images');

        $this->assertCount(4, $product->fresh()->gallery);
    }

    public function test_admin_can_delete_gallery_image_and_main_is_reassigned(): void
    {
        Storage::fake('public');
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/admin/products', $this->validPayload([
            'images' => [
                UploadedFile::fake()->image('pertama.jpg'),
                UploadedFile::fake()->image('kedua.jpg'),
            ],
        ]))->assertRedirect(route('admin.products.index'));

        $product = Product::where('title', 'Produk Uji')->first();
        $mainImage = $product->gallery->first();
        $secondImage = $product->gallery->last();

        $this->actingAs($admin)
            ->delete("/admin/products/{$product->id}/images/{$mainImage->id}")
            ->assertRedirect();

        Storage::disk('public')->assertMissing($mainImage->image_path);
        $this->assertDatabaseMissing('product_images', ['id' => $mainImage->id]);

        // Gambar utama bergeser ke gambar galeri berikutnya.
        $this->assertSame($secondImage->image_path, $product->fresh()->image);
        Storage::disk('public')->assertExists($secondImage->image_path);
    }

    public function test_product_form_renders_unique_fields_with_multipart_enctype(): void
    {
        Storage::fake('public');
        $admin = $this->makeAdmin();
        $category = Category::create(['name' => 'Elektronik', 'slug' => 'elektronik']);

        $product = Product::factory()->for($category)->create([
            'image' => 'products/dummy.jpg',
        ]);
        ProductImage::create(['product_id' => $product->id, 'image_path' => 'products/gallery.jpg', 'sort_order' => 1]);
        Storage::disk('public')->put('products/gallery.jpg', 'content');

        $response = $this->actingAs($admin)->get("/admin/products/{$product->id}/edit");

        $html = $response->getContent();

        // enctype wajib agar file gambar terkirim ke controller.
        $this->assertStringContainsString('enctype="multipart/form-data"', (string) $html);

        // Setiap field unik — stok hanya muncul satu kali.
        $this->assertSame(1, substr_count((string) $html, 'name="stock"'));
        $this->assertSame(1, substr_count((string) $html, 'name="price"'));
        foreach (['name="title"', 'name="slug"', 'name="description"', 'name="category_id"',
            'name="original_price"', 'name="weight_grams"', 'name="images[]"'] as $field) {
            $this->assertStringContainsString($field, (string) $html);
        }

        // Preview thumbnail galeri tampil dengan tombol hapus di luar form utama.
        $response->assertSee('gallery-preview')
            ->assertSee('storage/products/gallery.jpg')
            ->assertSee('data-delete-url');

        Storage::disk('public')->delete('products/gallery.jpg');
    }
}
