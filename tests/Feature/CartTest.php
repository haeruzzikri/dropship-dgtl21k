<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_add_product_to_cart_via_session(): void
    {
        $product = Product::factory()->create(['is_active' => true, 'stock' => 10]);

        $this->from('/catalog/'.$product->slug)
            ->post('/cart', ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect('/catalog/'.$product->slug);

        $cart = Cart::whereNull('user_id')->first();

        $this->assertNotNull($cart);
        $this->assertNotNull($cart->session_id);
        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_customer_can_add_product_to_cart(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create(['is_active' => true, 'stock' => 10]);

        $this->actingAs($customer)
            ->post('/cart', ['product_id' => $product->id, 'quantity' => 1])
            ->assertRedirect();

        $this->assertDatabaseHas('carts', ['user_id' => $customer->id]);
        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'quantity' => 1]);
    }

    public function test_adding_same_product_increments_quantity(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create(['is_active' => true, 'stock' => 10]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);
        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 3]);

        $cartItem = CartItem::where('product_id', $product->id)->first();

        $this->assertEquals(5, $cartItem->quantity);
    }

    public function test_customer_can_update_quantity(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create(['is_active' => true, 'stock' => 10]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);

        $this->actingAs($customer)
            ->post('/cart/update', ['product_id' => $product->id, 'quantity' => 4])
            ->assertRedirect(route('cart.index'));

        $this->assertEquals(4, CartItem::where('product_id', $product->id)->first()->quantity);
    }

    public function test_customer_can_remove_item_from_cart(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create(['is_active' => true, 'stock' => 10]);

        $this->actingAs($customer)->post('/cart', ['product_id' => $product->id, 'quantity' => 2]);

        $this->actingAs($customer)
            ->delete('/cart/'.$product->id)
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseMissing('cart_items', ['product_id' => $product->id]);
    }

    public function test_cart_rejects_quantity_exceeding_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create(['is_active' => true, 'stock' => 3]);

        $this->actingAs($customer)
            ->from('/catalog/'.$product->slug)
            ->post('/cart', ['product_id' => $product->id, 'quantity' => 5])
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseMissing('cart_items', ['product_id' => $product->id]);
    }

    public function test_cart_rejects_inactive_product(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create(['is_active' => false, 'stock' => 5]);

        $this->actingAs($customer)
            ->post('/cart', ['product_id' => $product->id, 'quantity' => 1])
            ->assertNotFound();

        $this->assertDatabaseMissing('cart_items', ['product_id' => $product->id]);
    }
}
