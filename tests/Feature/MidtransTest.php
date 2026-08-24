<?php

namespace Tests\Feature;

use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MidtransTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-test-server-key';

    protected function signature(string $orderId, string $statusCode, string $grossAmount): string
    {
        return hash('sha512', $orderId.$statusCode.$grossAmount.self::SERVER_KEY);
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['midtrans.server_key' => self::SERVER_KEY]);
    }

    public function test_webhook_requires_valid_signature(): void
    {
        $order = Order::factory()->create(['status' => 'pending']);

        $this->postJson('/api/payments/midtrans-notification', [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => '100000',
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertForbidden();

        $this->assertEquals('pending', $order->fresh()->status);
    }

    public function test_webhook_settlement_marks_order_as_paid(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create(['price' => 100000, 'stock' => 10]);
        $discount = Discount::factory()->create(['code' => 'HEMA10', 'times_used' => 0]);

        $order = Order::factory()->create([
            'user_id' => $customer->id,
            'grand_total' => 197000,
            'discount_code' => 'HEMA10',
            'discount_amount' => 20000,
            'status' => 'pending',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 100000,
            'subtotal' => 200000,
        ]);

        $this->postJson('/api/payments/midtrans-notification', [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => '197000',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'signature_key' => $this->signature($order->order_number, '200', '197000'),
        ])->assertOk();

        $this->assertEquals('paid', $order->fresh()->status);
        $this->assertEquals('qris', $order->fresh()->payment_type);
        $this->assertEquals(1, $discount->fresh()->times_used);
    }

    public function test_webhook_capture_with_fraud_accept_marks_order_as_paid(): void
    {
        $order = Order::factory()->create(['status' => 'pending', 'grand_total' => 50000]);

        $this->postJson('/api/payments/midtrans-notification', [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => '50000',
            'transaction_status' => 'capture',
            'fraud_status' => 'accept',
            'signature_key' => $this->signature($order->order_number, '200', '50000'),
        ])->assertOk();

        $this->assertEquals('paid', $order->fresh()->status);
    }

    public function test_webhook_expire_cancels_order_and_restores_stock(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::factory()->create(['stock' => 8]);

        $order = Order::factory()->create(['user_id' => $customer->id, 'status' => 'pending', 'grand_total' => 100000]);
        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 50000,
            'subtotal' => 100000,
        ]);

        $this->postJson('/api/payments/midtrans-notification', [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => '100000',
            'transaction_status' => 'expire',
            'signature_key' => $this->signature($order->order_number, '200', '100000'),
        ])->assertOk();

        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals(10, $product->fresh()->stock);
    }

    public function test_webhook_returns_404_for_unknown_order(): void
    {
        $this->postJson('/api/payments/midtrans-notification', [
            'order_id' => 'DGT-UNKNOWN',
            'status_code' => '200',
            'gross_amount' => '100000',
            'transaction_status' => 'settlement',
            'signature_key' => $this->signature('DGT-UNKNOWN', '200', '100000'),
        ])->assertNotFound();
    }
}
