<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardKpiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::create(['name' => 'calendar.view']);
        $role = Role::create(['name' => 'operator']);
        $role->givePermissionTo(['calendar.view']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_live_kpis_return_zero_when_no_active_courts(): void
    {
        $user = User::factory()->create();
        $user->assignRole('operator');

        $response = $this->actingAs($user)->getJson(route('dashboard.live-kpis'));

        $response->assertStatus(200)
            ->assertJson([
                'bookings_today' => 0,
                'occupied_now' => 0,
                'available_now' => 0,
                'total_courts' => 0,
                'occupancy_rate' => 0,
                'available_rate' => 0,
            ])
            ->assertJsonStructure(['as_of']);
    }

    public function test_live_kpis_count_distinct_active_courts_only(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-13 10:00:00'));

        $user = User::factory()->create();
        $user->assignRole('operator');

        $customer = Customer::factory()->create();
        $activeCourts = Court::factory()->count(4)->create(['is_active' => true]);
        $inactiveCourt = Court::factory()->create(['is_active' => false]);

        Booking::factory()->create([
            'customer_id' => $customer->id,
            'court_id' => $activeCourts[0]->id,
            'status' => 'reserved',
            'start_time' => Carbon::parse('2026-03-13 09:00:00'),
            'end_time' => Carbon::parse('2026-03-13 11:00:00'),
        ]);
        Booking::factory()->create([
            'customer_id' => $customer->id,
            'court_id' => $activeCourts[0]->id,
            'status' => 'checked_in',
            'start_time' => Carbon::parse('2026-03-13 09:30:00'),
            'end_time' => Carbon::parse('2026-03-13 10:30:00'),
        ]);
        Booking::factory()->create([
            'customer_id' => $customer->id,
            'court_id' => $activeCourts[1]->id,
            'status' => 'playing',
            'start_time' => Carbon::parse('2026-03-13 09:00:00'),
            'end_time' => Carbon::parse('2026-03-13 10:30:00'),
        ]);
        Booking::factory()->create([
            'customer_id' => $customer->id,
            'court_id' => $activeCourts[2]->id,
            'status' => 'cancelled',
            'start_time' => Carbon::parse('2026-03-13 09:00:00'),
            'end_time' => Carbon::parse('2026-03-13 11:00:00'),
        ]);
        Booking::factory()->create([
            'customer_id' => $customer->id,
            'court_id' => $activeCourts[3]->id,
            'status' => 'completed',
            'start_time' => Carbon::parse('2026-03-13 09:00:00'),
            'end_time' => Carbon::parse('2026-03-13 11:00:00'),
        ]);
        Booking::factory()->create([
            'customer_id' => $customer->id,
            'court_id' => $inactiveCourt->id,
            'status' => 'reserved',
            'start_time' => Carbon::parse('2026-03-13 09:00:00'),
            'end_time' => Carbon::parse('2026-03-13 11:00:00'),
        ]);

        $response = $this->actingAs($user)->getJson(route('dashboard.live-kpis'));

        $response->assertStatus(200)
            ->assertJson([
                'occupied_now' => 2,
                'available_now' => 2,
                'total_courts' => 4,
                'occupancy_rate' => 50,
                'available_rate' => 50,
            ]);
    }

    public function test_live_kpis_respects_time_boundaries(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-13 10:00:00'));

        $user = User::factory()->create();
        $user->assignRole('operator');

        $customer = Customer::factory()->create();
        $courts = Court::factory()->count(2)->create(['is_active' => true]);

        Booking::factory()->create([
            'customer_id' => $customer->id,
            'court_id' => $courts[0]->id,
            'status' => 'reserved',
            'start_time' => Carbon::parse('2026-03-13 10:00:00'),
            'end_time' => Carbon::parse('2026-03-13 11:00:00'),
        ]);
        Booking::factory()->create([
            'customer_id' => $customer->id,
            'court_id' => $courts[1]->id,
            'status' => 'reserved',
            'start_time' => Carbon::parse('2026-03-13 09:00:00'),
            'end_time' => Carbon::parse('2026-03-13 10:00:00'),
        ]);

        $response = $this->actingAs($user)->getJson(route('dashboard.live-kpis'));

        $response->assertStatus(200)
            ->assertJson([
                'occupied_now' => 1,
                'available_now' => 1,
                'total_courts' => 2,
                'occupancy_rate' => 50,
                'available_rate' => 50,
            ]);
    }

    public function test_live_kpis_handle_large_dataset_consistently(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-13 10:00:00'));

        $user = User::factory()->create();
        $user->assignRole('operator');

        $customer = Customer::factory()->create();
        $courts = collect();
        for ($i = 1; $i <= 120; $i++) {
            $courts->push(Court::create([
                'name' => "Sân kiểm thử {$i}",
                'sport_type' => 'badminton',
                'is_active' => true,
                'sort_order' => $i,
            ]));
        }

        foreach ($courts->take(80) as $court) {
            Booking::factory()->create([
                'customer_id' => $customer->id,
                'court_id' => $court->id,
                'status' => 'reserved',
                'start_time' => Carbon::parse('2026-03-13 09:00:00'),
                'end_time' => Carbon::parse('2026-03-13 11:00:00'),
            ]);
        }

        $response = $this->actingAs($user)->getJson(route('dashboard.live-kpis'));

        $response->assertStatus(200)
            ->assertJson([
                'occupied_now' => 80,
                'available_now' => 40,
                'total_courts' => 120,
                'occupancy_rate' => 67,
                'available_rate' => 33,
            ]);
    }
}
