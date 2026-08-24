<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_visit_is_recorded_with_ip_user_agent_and_date(): void
    {
        $this->withServerVariables([
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_USER_AGENT' => 'TestBrowser/1.0',
        ])->get('/');

        $this->assertDatabaseHas('visitors', [
            'ip_address' => '203.0.113.10',
            'user_agent' => 'TestBrowser/1.0',
            'visited_date' => today()->toDateString(),
        ]);
    }

    public function test_refreshing_page_does_not_double_count_visitor(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10']);

        $this->get('/');
        $this->get('/');
        $this->get('/catalog');

        $this->assertSame(1, Visitor::where('ip_address', '203.0.113.10')->count());
    }

    public function test_different_ips_are_counted_separately(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->get('/');
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])->get('/');

        $this->assertSame(2, Visitor::count());
    }

    public function test_admin_dashboard_shows_visitor_statistics(): void
    {
        Visitor::create(['ip_address' => '203.0.113.10', 'visited_date' => today()->toDateString()]);
        Visitor::create(['ip_address' => '198.51.100.77', 'visited_date' => today()->subDay()->toDateString()]);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertOk()
            ->assertSee('Pengunjung Hari Ini')
            ->assertSee('Total Pengunjung');
    }

    public function test_admin_dashboard_renders_without_visitors(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin')->assertOk();
    }
}
