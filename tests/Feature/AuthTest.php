<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SendOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_customer_and_queues_otp_notification(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'secretpass123',
            'password_confirmation' => 'secretpass123',
        ]);

        $response->assertRedirect(route('verify-otp.show'));

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('customer', $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertNotNull($user->otp_code);
        $this->assertNotNull($user->otp_expires_at);

        Notification::assertSentTo($user, SendOtpNotification::class, function ($notification) {
            return strlen($notification->otpCode) === 6
                && is_numeric($notification->otpCode);
        });
    }

    public function test_otp_verification_success_marks_email_verified(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
            'email_verified_at' => null,
            'otp_code' => Hash::make('123456'),
            'otp_expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->actingAs($user)->post('/verify-otp', ['otp' => '123456']);

        $response->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNull($user->fresh()->otp_code);
        $this->assertNull($user->fresh()->otp_expires_at);
    }

    public function test_otp_verification_fails_with_wrong_code(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
            'email_verified_at' => null,
            'otp_code' => Hash::make('123456'),
            'otp_expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->actingAs($user)->post('/verify-otp', ['otp' => '999999']);

        $response->assertSessionHasErrors('otp');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_otp_verification_fails_when_expired(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
            'email_verified_at' => null,
            'otp_code' => Hash::make('123456'),
            'otp_expires_at' => now()->subMinute(),
        ]);

        $response = $this->actingAs($user)->post('/verify-otp', ['otp' => '123456']);

        $response->assertSessionHasErrors('otp');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_resend_otp_regenerates_code_and_queues_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => 'customer',
            'email_verified_at' => null,
            'otp_code' => Hash::make('111111'),
            'otp_expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->actingAs($user)->post('/otp/resend');

        $response->assertSessionHas('status');
        Notification::assertSentTo($user, SendOtpNotification::class);
        $fresh = $user->fresh();
        $this->assertNotNull($fresh->otp_code);
        $this->assertFalse(Hash::check('111111', $fresh->otp_code));
    }

    public function test_unverified_customer_is_blocked_from_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect(route('verify-otp.show'));
    }

    public function test_verified_customer_can_access_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
    }

    public function test_admin_login_page_renders(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Admin Panel')
            ->assertSee('Login Admin');
    }

    public function test_admin_login_grants_access_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@example.com',
            'email_verified_at' => now(),
            'password' => 'secretpass123',
        ]);

        $response = $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'secretpass123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_admin_login_rejects_customer_account(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'email' => 'customer@example.com',
            'email_verified_at' => now(),
            'password' => 'secretpass123',
        ]);

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => $customer->email,
            'password' => 'secretpass123',
        ]);

        $response->assertRedirect('/admin/login');
        $response->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_customer_login_rejects_admin_account(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@example.com',
            'email_verified_at' => now(),
            'password' => 'secretpass123',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $admin->email,
            'password' => 'secretpass123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_guest_redirects_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_customer_cannot_access_admin_dashboard(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_register_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->flushSession();
            $this->app['auth']->forgetGuards();
            $this->post('/register', [
                'name' => 'User '.$i,
                'email' => "user{$i}@example.com",
                'password' => 'secretpass123',
                'password_confirmation' => 'secretpass123',
            ])->assertRedirect(route('verify-otp.show'));
        }

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->post('/register', [
            'name' => 'Spam',
            'email' => 'spam@example.com',
            'password' => 'secretpass123',
            'password_confirmation' => 'secretpass123',
        ])->assertStatus(429);
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'someone@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'someone@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
