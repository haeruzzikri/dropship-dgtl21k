<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function sidebarLabels(): array
    {
        return ['Dashboard', 'Pesanan Masuk', 'Katalog Produk', 'Diskon / Promo', 'Pengaturan Margin'];
    }

    public function test_admin_dashboard_renders_sidebar_layout(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertOk();

        foreach ($this->sidebarLabels() as $label) {
            $response->assertSee($label);
        }

        $response->assertSee('sidebar-toggle');
    }

    public function test_admin_layout_renders_sidebar_and_content_side_by_side(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertOk()
            ->assertSee('flex h-screen')
            ->assertSee('w-64')
            ->assertSee('flex-1')
            ->assertSee('flex-col')
            ->assertSee('overflow-y-auto')
            ->assertSee('Dashboard Admin');
    }

    public function test_admin_pages_render_without_error(): void
    {
        $admin = $this->makeAdmin();

        $pages = ['/admin', '/admin/orders', '/admin/products', '/admin/discounts', '/admin/settings/margin'];

        foreach ($pages as $page) {
            $this->actingAs($admin)->get($page)->assertOk();
        }
    }

    public function test_customer_cannot_access_margin_settings(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/admin/settings/margin')->assertRedirect(route('admin.login'));
    }

    public function test_guest_cannot_access_margin_settings(): void
    {
        $this->get('/admin/settings/margin')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_update_shipping_margin(): void
    {
        Setting::set('shipping_markup_value', '5000');

        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->from('/admin/settings/margin')
            ->post('/admin/settings/margin', ['shipping_markup_value' => 7500])
            ->assertRedirect(route('admin.settings.margin'));

        $this->assertEquals('7500', setting('shipping_markup_value'));
    }

    public function test_margin_settings_rejects_invalid_value(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->from('/admin/settings/margin')
            ->post('/admin/settings/margin', ['shipping_markup_value' => -1])
            ->assertSessionHasErrors('shipping_markup_value');
    }
}