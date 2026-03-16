<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ItemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::create(['name' => 'items.manage']);

        $role = Role::create(['name' => 'manager']);
        $role->givePermissionTo(['items.manage']);
    }

    public function test_can_list_items()
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        Item::create([
            'type' => 'product',
            'name' => 'Nước suối',
            'sale_price' => 10000,
            'cost_price' => 7000,
            'stock_quantity' => 10,
            'track_inventory' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/items/data');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'type', 'sale_price', 'track_inventory', 'is_active']
                ],
                'meta'
            ]);
    }

    public function test_can_create_item()
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        $response = $this->actingAs($user)
            ->postJson('/items', [
                'type' => 'product',
                'name' => 'Khăn lạnh',
                'sale_price' => 5000,
                'cost_price' => 3000,
                'stock_quantity' => 20,
                'track_inventory' => true,
                'is_active' => true,
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('items', [
            'name' => 'Khăn lạnh',
            'sale_price' => 5000,
            'stock_quantity' => 20,
        ]);
    }

    public function test_can_update_item()
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        $item = Item::create([
            'type' => 'product',
            'name' => 'Cầu lông',
            'sale_price' => 120000,
            'cost_price' => 90000,
            'stock_quantity' => 15,
            'track_inventory' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/items/{$item->id}", [
                'type' => 'product',
                'name' => 'Cầu lông loại A',
                'sale_price' => 140000,
                'cost_price' => 100000,
                'stock_quantity' => 12,
                'track_inventory' => true,
                'is_active' => true,
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'name' => 'Cầu lông loại A',
            'sale_price' => 140000,
            'stock_quantity' => 12,
        ]);
    }

    public function test_can_delete_item()
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        $item = Item::create([
            'type' => 'product',
            'name' => 'Nước tăng lực',
            'sale_price' => 15000,
            'cost_price' => 10000,
            'stock_quantity' => 5,
            'track_inventory' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/items/{$item->id}");

        $response->assertStatus(204);

        $this->assertDatabaseMissing('items', [
            'id' => $item->id,
        ]);
    }
}
