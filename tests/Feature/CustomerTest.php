<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Setup permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::create(['name' => 'customers.view']);
        Permission::create(['name' => 'customers.create_update']);
        Permission::create(['name' => 'customers.delete']); // manager only usually
        
        $role = Role::create(['name' => 'operator']);
        $role->givePermissionTo(['customers.view', 'customers.create_update']);
        
        $managerRole = Role::create(['name' => 'manager']);
        $managerRole->givePermissionTo(['customers.view', 'customers.create_update', 'customers.delete']);
    }

    public function test_can_list_customers()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');
        
        Customer::factory()->count(5)->create();

        $response = $this->actingAs($user)
            ->getJson('/customers/data');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'phone', 'email', 'bookings_count']
                ],
                'meta'
            ]);
    }

    public function test_can_create_customer()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');
        
        $response = $this->actingAs($user)
            ->postJson('/customers', [
                'name' => 'New Test Customer',
                'phone' => '0912345678',
                'email' => 'test@example.com',
            ]);

        $response->assertStatus(201);
        
        $this->assertDatabaseHas('customers', [
            'name' => 'New Test Customer',
            'phone' => '0912345678',
        ]);
    }

    public function test_can_update_customer()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');
        
        $customer = Customer::factory()->create([
            'phone' => '0901234567',
        ]);
        
        $response = $this->actingAs($user)
            ->putJson("/customers/{$customer->id}", [
                'name' => 'Updated Name',
                'phone' => $customer->phone,
                'email' => 'updated@example.com',
            ]);

        $response->assertStatus(200);
        
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ]);
    }
    
    public function test_validate_unique_phone_on_create()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');
        
        Customer::factory()->create(['phone' => '0900000000']);
        
        $response = $this->actingAs($user)
            ->postJson('/customers', [
                'name' => 'Duplicate Phone Customer',
                'phone' => '0900000000',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_validate_phone_format_on_create()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        $response = $this->actingAs($user)
            ->postJson('/customers', [
                'name' => 'Invalid Phone Customer',
                'phone' => 'abcxyz',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_can_search_customer_bookings_by_approximate_code()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        $customer = Customer::factory()->create();

        Booking::factory()->create([
            'customer_id' => $customer->id,
            'code' => 'BK-ABC12345',
            'note' => 'Đơn đúng cần tìm',
        ]);

        Booking::factory()->create([
            'customer_id' => $customer->id,
            'code' => 'BK-ZZZ99999',
            'note' => 'Đơn khác',
        ]);

        $response = $this->actingAs($user)
            ->getJson("/customers/{$customer->id}/bookings?search=abc123");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'BK-ABC12345');
    }
}
