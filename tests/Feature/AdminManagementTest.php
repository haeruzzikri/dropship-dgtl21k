<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('password-lama'),
        ]);
    }

    public function test_guest_cannot_access_create_admin_form(): void
    {
        $this->get('/admin/admins/create')->assertRedirect(route('admin.login'));
    }

    public function test_customer_cannot_access_create_admin_form(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/admin/admins/create')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_create_admin_form(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/admin/admins/create')
            ->assertOk()
            ->assertSee('Tambah Admin')
            ->assertSee('Manajemen Admin');
    }

    public function test_admin_can_create_new_admin_account(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->actingAs($admin)->post('/admin/admins', [
            'name' => 'Admin Baru',
            'email' => 'admin-baru@example.com',
            'password' => 'rahasia-123',
            'password_confirmation' => 'rahasia-123',
        ]);

        $response->assertRedirect(route('admin.admins.create'))
            ->assertSessionHas('status');

        $newAdmin = User::where('email', 'admin-baru@example.com')->first();

        $this->assertNotNull($newAdmin);
        $this->assertSame('admin', $newAdmin->role);
        $this->assertTrue(Hash::check('rahasia-123', $newAdmin->password));
        $this->assertNotNull($newAdmin->email_verified_at);
    }

    public function test_create_admin_rejects_duplicate_email_and_mismatched_password(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->post('/admin/admins', [
            'name' => 'Duplikat',
            'email' => $admin->email,
            'password' => 'rahasia-123',
            'password_confirmation' => 'rahasia-123',
        ])->assertSessionHasErrors('email');

        $this->actingAs($admin)->post('/admin/admins', [
            'name' => 'Mismatch',
            'email' => 'mismatch@example.com',
            'password' => 'rahasia-123',
            'password_confirmation' => 'beda-12345',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'mismatch@example.com']);
    }

    public function test_admin_can_edit_own_profile(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/admin/profile')
            ->assertOk()
            ->assertSee('Profil Saya');

        $this->actingAs($admin)->put('/admin/profile', [
            'name' => 'Nama Baru Admin',
            'email' => 'nama-baru@example.com',
        ])->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'name' => 'Nama Baru Admin',
            'email' => 'nama-baru@example.com',
        ]);
    }

    public function test_admin_password_change_requires_current_password(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->put('/admin/profile/password', [
            'current_password' => 'salah-banget',
            'password' => 'password-baru-1',
            'password_confirmation' => 'password-baru-1',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password-lama', $admin->fresh()->password));

        $this->actingAs($admin)->put('/admin/profile/password', [
            'current_password' => 'password-lama',
            'password' => 'password-baru-1',
            'password_confirmation' => 'password-baru-1',
        ])->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('password-baru-1', $admin->fresh()->password));
    }
}
