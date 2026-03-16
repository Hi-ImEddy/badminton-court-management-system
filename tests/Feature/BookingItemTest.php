<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BookingItemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::create(['name' => 'invoices.checkout']);
        Permission::create(['name' => 'items.manage']);

        $role = Role::create(['name' => 'operator']);
        $role->givePermissionTo(['invoices.checkout', 'items.manage']);
    }

    public function test_can_add_item_to_booking()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        $booking = Booking::factory()->create();

        $item = Item::create([
            'type' => 'product',
            'name' => 'Nước suối',
            'sale_price' => 10000,
            'cost_price' => 7000,
            'stock_quantity' => 10,
            'track_inventory' => true,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->postJson('/items', [
                'type' => 'product',
                'name' => 'Vợt cầu lông',
                'sale_price' => 200000,
                'cost_price' => 150000,
                'stock_quantity' => 5,
                'track_inventory' => true,
                'is_active' => true,
            ])
            ->assertStatus(201);

        $response = $this->actingAs($user)
            ->postJson("/bookings/{$booking->id}/items", [
                'item_id' => $item->id,
                'quantity' => 2,
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'booking_id',
                    'item_id',
                    'quantity',
                    'unit_price',
                    'total_price',
                ]
            ]);

        $this->assertDatabaseHas('booking_items', [
            'booking_id' => $booking->id,
            'item_id' => $item->id,
            'quantity' => 2,
            'unit_price' => 10000,
            'total_price' => 20000,
        ]);

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'stock_quantity' => 8,
        ]);
    }
}
