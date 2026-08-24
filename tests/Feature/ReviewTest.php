<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function makeCustomer(): User
    {
        return User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);
    }

    protected function makeCompletedOrderWithProduct(User $customer, Product $product): Order
    {
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'status' => 'completed',
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => $product->price,
            'subtotal' => $product->price,
        ]);

        return $order;
    }

    public function test_guest_cannot_submit_review(): void
    {
        $this->post('/customer/reviews', [
            'order_id' => 1,
            'product_id' => 1,
            'rating' => 5,
        ])->assertRedirect('/login');
    }

    public function test_customer_can_review_product_in_completed_order(): void
    {
        $customer = $this->makeCustomer();
        $product = Product::factory()->create();
        $order = $this->makeCompletedOrderWithProduct($customer, $product);

        $response = $this->actingAs($customer)->post('/customer/reviews', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => 'Barang bagus dan cepat sampai!',
        ]);

        $response->assertRedirect(route('customer.orders.show', $order));

        $this->assertDatabaseHas('reviews', [
            'user_id' => $customer->id,
            'order_id' => $order->id,
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => 'Barang bagus dan cepat sampai!',
            'is_approved' => 1,
        ]);
    }

    public function test_cannot_review_order_that_is_not_completed(): void
    {
        $customer = $this->makeCustomer();
        $product = Product::factory()->create();
        $order = Order::factory()->create(['user_id' => $customer->id, 'status' => 'shipped']);
        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => $product->price,
            'subtotal' => $product->price,
        ]);

        $this->actingAs($customer)
            ->post('/customer/reviews', [
                'order_id' => $order->id,
                'product_id' => $product->id,
                'rating' => 4,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_cannot_review_product_not_in_order(): void
    {
        $customer = $this->makeCustomer();
        $purchased = Product::factory()->create();
        $other = Product::factory()->create();
        $order = $this->makeCompletedOrderWithProduct($customer, $purchased);

        $this->actingAs($customer)
            ->post('/customer/reviews', [
                'order_id' => $order->id,
                'product_id' => $other->id,
                'rating' => 5,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_cannot_review_another_users_order(): void
    {
        $customer = $this->makeCustomer();
        $otherCustomer = $this->makeCustomer();
        $product = Product::factory()->create();
        $order = $this->makeCompletedOrderWithProduct($otherCustomer, $product);

        $this->actingAs($customer)
            ->post('/customer/reviews', [
                'order_id' => $order->id,
                'product_id' => $product->id,
                'rating' => 5,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_cannot_submit_duplicate_review_for_same_order_and_product(): void
    {
        $customer = $this->makeCustomer();
        $product = Product::factory()->create();
        $order = $this->makeCompletedOrderWithProduct($customer, $product);

        Review::create([
            'user_id' => $customer->id,
            'order_id' => $order->id,
            'product_id' => $product->id,
            'rating' => 5,
            'is_approved' => true,
        ]);

        $this->actingAs($customer)
            ->post('/customer/reviews', [
                'order_id' => $order->id,
                'product_id' => $product->id,
                'rating' => 3,
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_review_validation_rejects_invalid_rating(): void
    {
        $customer = $this->makeCustomer();
        $product = Product::factory()->create();
        $order = $this->makeCompletedOrderWithProduct($customer, $product);

        $this->actingAs($customer)
            ->from('/customer/orders/'.$order->order_number)
            ->post('/customer/reviews', [
                'order_id' => $order->id,
                'product_id' => $product->id,
                'rating' => 7,
            ])
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_order_detail_shows_review_form_only_when_completed(): void
    {
        $customer = $this->makeCustomer();
        $product = Product::factory()->create();

        $completed = $this->makeCompletedOrderWithProduct($customer, $product);
        $pending = Order::factory()->create(['user_id' => $customer->id, 'status' => 'pending']);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $completed))
            ->assertOk()
            ->assertSee('Beri Ulasan')
            ->assertSee($product->title);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $pending))
            ->assertOk()
            ->assertDontSee('Beri Ulasan');
    }

    public function test_catalog_detail_shows_average_rating_and_reviews(): void
    {
        $customer = $this->makeCustomer();
        $product = Product::factory()->create(['is_active' => true]);

        $order = $this->makeCompletedOrderWithProduct($customer, $product);
        Review::create([
            'user_id' => $customer->id,
            'order_id' => $order->id,
            'product_id' => $product->id,
            'rating' => 4,
            'comment' => 'Produk berkualitas.',
            'is_approved' => true,
        ]);

        $this->get("/catalog/{$product->slug}")
            ->assertOk()
            ->assertSee('Produk berkualitas.')
            ->assertSee('4.0')
            ->assertSee('1 ulasan');
    }

    public function test_catalog_detail_ignores_unapproved_reviews(): void
    {
        $customer = $this->makeCustomer();
        $product = Product::factory()->create(['is_active' => true]);
        $order = $this->makeCompletedOrderWithProduct($customer, $product);

        Review::create([
            'user_id' => $customer->id,
            'order_id' => $order->id,
            'product_id' => $product->id,
            'rating' => 1,
            'comment' => 'Belum disetujui.',
            'is_approved' => false,
        ]);

        $this->get("/catalog/{$product->slug}")
            ->assertOk()
            ->assertDontSee('Belum disetujui.')
            ->assertSee('Belum ada ulasan');
    }
}