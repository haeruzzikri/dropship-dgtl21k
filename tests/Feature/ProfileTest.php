<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_profile_page(): void
    {
        $this->get(route('profile.index'))->assertRedirect('/login');
    }

    public function test_customer_can_view_profile_page(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertSee($customer->name)
            ->assertSee($customer->email);
    }

    public function test_customer_can_update_profile_data(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)->put(route('profile.update'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
        ]);

        $response->assertRedirect(route('profile.index'));

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
        ]);
    }

    public function test_profile_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $customer = User::factory()->create(['role' => 'customer']);
        $originalEmail = $customer->email;

        $this->actingAs($customer)
            ->put(route('profile.update'), [
                'name' => $customer->name,
                'email' => 'taken@example.com',
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame($originalEmail, $customer->fresh()->email);
    }

    public function test_customer_can_keep_own_email_when_updating_profile(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->put(route('profile.update'), [
                'name' => 'Nama Baru',
                'email' => $customer->email,
            ])
            ->assertSessionDoesntHaveErrors();

        $this->assertSame('Nama Baru', $customer->fresh()->name);
    }

    public function test_customer_can_update_password(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'password' => Hash::make('password-lama'),
        ]);

        $this->actingAs($customer)
            ->put(route('profile.password'), [
                'current_password' => 'password-lama',
                'password' => 'rahasia-baru',
                'password_confirmation' => 'rahasia-baru',
            ])
            ->assertRedirect(route('profile.index'));

        $this->assertTrue(Hash::check('rahasia-baru', $customer->fresh()->password));
    }

    public function test_update_password_rejects_wrong_current_password(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'password' => Hash::make('password-lama'),
        ]);

        $this->actingAs($customer)
            ->put(route('profile.password'), [
                'current_password' => 'bukan-password',
                'password' => 'rahasia-baru',
                'password_confirmation' => 'rahasia-baru',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password-lama', $customer->fresh()->password));
    }
}
