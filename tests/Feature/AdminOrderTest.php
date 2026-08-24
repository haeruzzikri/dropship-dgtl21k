<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderShippedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_access_admin_orders(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/admin/orders')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_order_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::factory()->create(['user_id' => $customer->id]);

        $this->actingAs($admin)
            ->get('/admin/orders')
            ->assertOk()
            ->assertSee($order->order_number);
    }

    public function test_admin_order_detail_shows_copy_address_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'shipping_address_json' => [
                'recipient_name' => 'Budi Santoso',
                'phone' => '081234567890',
                'detail_address' => 'Jl. Merdeka No. 10',
                'city_name' => 'Jakarta Barat',
                'province_name' => 'DKI Jakarta',
                'postal_code' => '11140',
            ],
        ]);

        $this->actingAs($admin)
            ->get('/admin/orders/'.$order->id)
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('081234567890')
            ->assertSee('Jakarta Barat')
            ->assertSee('DKI Jakarta')
            ->assertSee('11140')
            ->assertSee('Copy Alamat Shopee');
    }

    public function test_admin_can_ship_order_with_tracking_number_and_notify_customer(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::factory()->create(['user_id' => $customer->id, 'status' => 'paid']);

        $this->actingAs($admin)
            ->post('/admin/orders/'.$order->id.'/ship', [
                'tracking_number' => 'SPSQID1234567890',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertEquals('shipped', $order->fresh()->status);
        $this->assertEquals('SPSQID1234567890', $order->fresh()->tracking_number);

        Notification::assertSentTo($customer, OrderShippedNotification::class);
    }

    public function test_admin_can_move_order_to_processing_and_completed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::factory()->create(['user_id' => $customer->id, 'status' => 'paid']);

        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/status', ['status' => 'processing'])
            ->assertRedirect();

        $this->assertEquals('processing', $order->fresh()->status);

        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/status', ['status' => 'completed'])
            ->assertRedirect();

        $this->assertEquals('completed', $order->fresh()->status);
    }

    public function test_admin_cancel_order_restores_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create(['stock' => 5]);

        $order = Order::factory()->create(['user_id' => $customer->id, 'status' => 'pending']);
        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 50000,
            'subtotal' => 100000,
        ]);

        $this->actingAs($admin)->post('/admin/orders/'.$order->id.'/status', ['status' => 'cancelled'])
            ->assertRedirect();

        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals(7, $product->fresh()->stock);
    }
}
