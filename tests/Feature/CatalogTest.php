<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_index_lists_only_active_products(): void
    {
        Product::factory()->create(['is_active' => true, 'title' => 'Produk Aktif']);
        Product::factory()->create(['is_active' => false, 'title' => 'Produk Nonaktif']);

        $response = $this->get('/catalog');

        $response->assertOk();
        $response->assertSee('Produk Aktif');
        $response->assertDontSee('Produk Nonaktif');
    }

    public function test_catalog_detail_shows_active_product(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $this->get("/catalog/{$product->slug}")
            ->assertOk()
            ->assertSee($product->title)
            ->assertSee(number_format($product->price, 0, ',', '.'));
    }

    public function test_catalog_detail_returns_404_for_inactive_product(): void
    {
        $product = Product::factory()->create(['is_active' => false]);

        $this->get("/catalog/{$product->slug}")->assertNotFound();
    }

    public function test_catalog_supports_search(): void
    {
        Product::factory()->create(['is_active' => true, 'title' => 'Keyboard Mekanik']);
        Product::factory()->create(['is_active' => true, 'title' => 'Mouse Wireless']);

        $response = $this->get('/catalog?search=keyboard');

        $response->assertOk();
        $response->assertSee('Keyboard Mekanik');
        $response->assertDontSee('Mouse Wireless');
    }
}
