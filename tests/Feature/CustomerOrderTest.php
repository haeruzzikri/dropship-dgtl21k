<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function makeCustomer(): User
    {
        return User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);
    }

    protected function makeOrder(User $customer, array $overrides = []): Order
    {
        return Order::factory()->create(array_merge([
            'user_id' => $customer->id,
            'status' => 'processing',
        ], $overrides));
    }

    public function test_order_detail_shows_tracking_section_with_status_badge(): void
    {
        $customer = $this->makeCustomer();
        $order = $this->makeOrder($customer, ['status' => 'shipped']);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('Status Pengiriman')
            ->assertSee('SHIPPED');
    }

    public function test_order_detail_shows_pending_status_in_yellow_badge(): void
    {
        $customer = $this->makeCustomer();
        $order = $this->makeOrder($customer, ['status' => 'pending']);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('bg-amber-100')
            ->assertSee('PENDING')
            ->assertSee('Resi belum tersedia / Sedang diproses');
    }

    public function test_order_detail_shows_tracking_number_and_copy_button_when_resi_available(): void
    {
        $customer = $this->makeCustomer();
        $order = $this->makeOrder($customer, [
            'status' => 'shipped',
            'tracking_number' => 'SPSQID1234567890',
        ]);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('SPSQID1234567890')
            ->assertSee('Copy Resi')
            ->assertSee('copy-resi');
    }

    public function test_order_detail_hides_copy_button_when_resi_unavailable(): void
    {
        $customer = $this->makeCustomer();
        $order = $this->makeOrder($customer, ['status' => 'processing']);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('Resi belum tersedia / Sedang diproses')
            ->assertDontSee('Copy Resi');
    }

    public function test_completed_order_shows_green_badge(): void
    {
        $customer = $this->makeCustomer();
        $order = $this->makeOrder($customer, ['status' => 'completed']);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('bg-emerald-100')
            ->assertSee('COMPLETED');
    }

    public function test_cannot_view_another_users_order(): void
    {
        $customer = $this->makeCustomer();
        $otherCustomer = $this->makeCustomer();
        $order = $this->makeOrder($otherCustomer);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertForbidden();
    }

    public function test_dashboard_renders_order_history_table(): void
    {
        $customer = $this->makeCustomer();
        $order = $this->makeOrder($customer, [
            'status' => 'shipped',
            'tracking_number' => 'SPSQID1234567890',
        ]);

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Riwayat Pesanan')
            ->assertSee($order->order_number)
            ->assertSee('Lihat Detail')
            ->assertSee('SHIPPED')
            ->assertSee(route('customer.orders.show', $order));
    }

    public function test_dashboard_shows_empty_state_when_no_orders(): void
    {
        $customer = $this->makeCustomer();

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Riwayat Pesanan')
            ->assertSee('Anda belum memiliki pesanan.')
            ->assertSee('Mulai belanja sekarang!');
    }
}