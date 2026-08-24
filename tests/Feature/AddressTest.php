<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_address_book(): void
    {
        $this->get('/customer/addresses')->assertRedirect('/login');
    }

    public function test_customer_can_add_address(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $response = $this->actingAs($customer)->post('/customer/addresses', [
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'destination_id' => '12645',
            'province_name' => 'DKI JAKARTA',
            'city_name' => 'KOTA ADM. JAKARTA SELATAN',
            'district_name' => 'KEBAYORAN BARU',
            'detail_address' => 'Jl. Merdeka No. 10, RT 02 RW 01',
            'postal_code' => '12170',
            'is_primary' => 1,
        ]);

        $response->assertRedirect(route('customer.addresses.index'));

        $this->assertDatabaseHas('shipping_addresses', [
            'user_id' => $customer->id,
            'recipient_name' => 'Budi Santoso',
            'destination_id' => '12645',
            'city_name' => 'KOTA ADM. JAKARTA SELATAN',
            'is_primary' => 1,
        ]);
    }

    public function test_only_one_primary_address_per_customer(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $this->actingAs($customer)->post('/customer/addresses', [
            'recipient_name' => 'Alamat 1',
            'phone' => '081111111111',
            'destination_id' => '12645',
            'province_name' => 'DKI JAKARTA',
            'city_name' => 'KOTA ADM. JAKARTA SELATAN',
            'district_name' => 'KEBAYORAN BARU',
            'detail_address' => 'Jl. Satu No. 1',
            'is_primary' => 1,
        ]);

        $this->actingAs($customer)->post('/customer/addresses', [
            'recipient_name' => 'Alamat 2',
            'phone' => '082222222222',
            'destination_id' => '12812',
            'province_name' => 'JAWA BARAT',
            'city_name' => 'KOTA BANDUNG',
            'district_name' => 'SUKAJADI',
            'detail_address' => 'Jl. Dua No. 2',
            'is_primary' => 1,
        ]);

        $this->assertEquals(1, $customer->shippingAddresses()->where('is_primary', 1)->count());
    }

    public function test_customer_cannot_modify_another_users_address(): void
    {
        $owner = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);
        $intruder = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $address = $owner->shippingAddresses()->create([
            'recipient_name' => 'Pemilik',
            'phone' => '081234567890',
            'destination_id' => '12645',
            'province_name' => 'DKI JAKARTA',
            'city_name' => 'KOTA ADM. JAKARTA SELATAN',
            'district_name' => 'KEBAYORAN BARU',
            'detail_address' => 'Jl. Milik Saya',
        ]);

        $this->actingAs($intruder)
            ->put("/customer/addresses/{$address->id}", [
                'recipient_name' => 'Peretas',
                'phone' => '089999999999',
                'destination_id' => '12638',
                'province_name' => 'DKI JAKARTA',
                'city_name' => 'KOTA ADM. JAKARTA SELATAN',
                'district_name' => 'KEBAYORAN LAMA',
                'detail_address' => 'Jl. Jahat',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('shipping_addresses', ['id' => $address->id, 'recipient_name' => 'Pemilik']);
    }

    public function test_customer_can_delete_address(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);
        $address = $customer->shippingAddresses()->create([
            'recipient_name' => 'Akan Dihapus',
            'phone' => '081234567890',
            'destination_id' => '12645',
            'province_name' => 'DKI JAKARTA',
            'city_name' => 'KOTA ADM. JAKARTA SELATAN',
            'district_name' => 'KEBAYORAN BARU',
            'detail_address' => 'Jl. Hapus',
            'is_primary' => 1,
        ]);

        $this->actingAs($customer)
            ->delete("/customer/addresses/{$address->id}")
            ->assertRedirect(route('customer.addresses.index'));

        $this->assertDatabaseMissing('shipping_addresses', ['id' => $address->id]);
    }
}
