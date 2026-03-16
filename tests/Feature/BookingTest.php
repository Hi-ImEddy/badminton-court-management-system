<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Setup permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::create(['name' => 'bookings.create']);
        Permission::create(['name' => 'bookings.update']);
        Permission::create(['name' => 'bookings.view']); // if needed
        Permission::create(['name' => 'calendar.view']);
        Permission::create(['name' => 'invoices.checkout']);

        $role = Role::create(['name' => 'operator']);
        $role->givePermissionTo(['bookings.create', 'bookings.update', 'calendar.view', 'invoices.checkout']);
    }

    public function test_can_create_booking()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        $court = Court::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/bookings', [
                'court_id' => $court->id,
                'customer_name' => 'New Customer',
                'customer_phone' => '0987654321',
                'start_time' => now()->addDay()->setHour(10)->setMinute(0)->format('Y-m-d H:i:s'),
                'end_time' => now()->addDay()->setHour(11)->setMinute(0)->format('Y-m-d H:i:s'),
                'note' => 'Test booking',
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('customers', [
            'name' => 'New Customer',
            'phone' => '0987654321',
        ]);

        $this->assertDatabaseHas('bookings', [
            'court_id' => $court->id,
            'note' => 'Test booking',
        ]);
    }

    public function test_can_update_booking()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        $court = Court::factory()->create();
        $customer = Customer::factory()->create();

        $booking = Booking::factory()->create([
            'court_id' => $court->id,
            'customer_id' => $customer->id,
            'start_time' => now()->addDay()->setHour(10)->setMinute(0),
            'end_time' => now()->addDay()->setHour(11)->setMinute(0),
        ]);

        $response = $this->actingAs($user)
            ->putJson("/bookings/{$booking->id}", [
                'court_id' => $court->id, // Same court
                'start_time' => now()->addDay()->setHour(11)->setMinute(0)->format('Y-m-d H:i:s'), // Moved 1 hour later
                'end_time' => now()->addDay()->setHour(12)->setMinute(0)->format('Y-m-d H:i:s'),
                'customer_name' => 'Updated Name', // Changed name
                'customer_phone' => $customer->phone,
                'note' => 'Updated note',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'note' => 'Updated note',
            'start_time' => now()->addDay()->setHour(11)->setMinute(0)->format('Y-m-d H:i:s'),
        ]);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_prevent_booking_overlap_on_create()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');
        $court = Court::factory()->create();

        // Existing booking 10:00 - 11:00
        Booking::factory()->create([
            'court_id' => $court->id,
            'start_time' => now()->addDay()->setHour(10)->setMinute(0),
            'end_time' => now()->addDay()->setHour(11)->setMinute(0),
        ]);

        // Try to create overlapping booking 10:30 - 11:30
        $response = $this->actingAs($user)
            ->postJson('/bookings', [
                'court_id' => $court->id,
                'customer_name' => 'Overlap Customer',
                'customer_phone' => '0999999999',
                'start_time' => now()->addDay()->setHour(10)->setMinute(30)->format('Y-m-d H:i:s'),
                'end_time' => now()->addDay()->setHour(11)->setMinute(30)->format('Y-m-d H:i:s'),
            ]);

        $response->assertStatus(422); // Validation error handled in Controller
    }

    public function test_can_complete_booking_when_checkout()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');
        $court = Court::factory()->create();
        $customer = Customer::factory()->create();

        $booking = Booking::factory()->create([
            'court_id' => $court->id,
            'customer_id' => $customer->id,
            'status' => 'checked_in',
        ]);

        $response = $this->actingAs($user)->postJson("/bookings/{$booking->id}/complete");

        $response->assertStatus(200);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'completed',
        ]);
    }

    public function test_show_vietnamese_required_message_for_customer_phone_on_create()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');
        $court = Court::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/bookings', [
                'court_id' => $court->id,
                'customer_name' => 'Khách mới',
                'start_time' => now()->addDay()->setHour(10)->setMinute(0)->format('Y-m-d H:i:s'),
                'end_time' => now()->addDay()->setHour(11)->setMinute(0)->format('Y-m-d H:i:s'),
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['customer_phone'])
            ->assertJsonPath('errors.customer_phone.0', 'Số điện thoại khách hàng là bắt buộc.');
    }

    public function test_show_vietnamese_required_message_for_customer_phone_on_recurring_booking()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');
        $court = Court::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/bookings/recurring', [
                'customer_name' => 'Khách mới',
                'court_id' => $court->id,
                'start_date' => now()->addDay()->toDateString(),
                'months' => 1,
                'patterns' => [
                    [
                        'day_of_week' => 1,
                        'start_time' => '10:00',
                        'end_time' => '11:00',
                    ],
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['customer_phone'])
            ->assertJsonPath('errors.customer_phone.0', 'Số điện thoại khách hàng là bắt buộc.');
    }
}
