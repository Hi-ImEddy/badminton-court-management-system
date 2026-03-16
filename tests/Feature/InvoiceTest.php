<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Setup permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::create(['name' => 'invoices.checkout']);
        Permission::create(['name' => 'invoices.view']);
        Permission::create(['name' => 'calendar.view']);
        
        $role = Role::create(['name' => 'operator']);
        $role->givePermissionTo(['invoices.checkout', 'invoices.view', 'calendar.view']);
    }

    public function test_can_preview_invoice_for_booking()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');
        
        $customer = Customer::factory()->create();
        $court = Court::factory()->create();
        
        $booking = Booking::factory()->create([
            'customer_id' => $customer->id,
            'court_id' => $court->id,
            'start_time' => now()->addHours(1),
            'end_time' => now()->addHours(2),
        ]);

        $response = $this->actingAs($user)
            ->getJson("/bookings/{$booking->id}/invoice");

        // It returns 201 because the invoice was just created
        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'booking_id',
                    'final_amount',
                    'debt_amount',
                ]
            ]);
    }

    public function test_can_process_payment()
    {
        $user = User::factory()->create();
        $user->assignRole('operator');
        
        $customer = Customer::factory()->create();
        $court = Court::factory()->create();
        
        $booking = Booking::factory()->create([
            'customer_id' => $customer->id,
            'court_id' => $court->id,
            'start_time' => now()->addHours(1),
            'end_time' => now()->addHours(2),
        ]);

        // 1. Get invoice to ensure it exists
        $response = $this->actingAs($user)
            ->getJson("/bookings/{$booking->id}/invoice");
            
        $invoiceId = $response->json('data.id');
        $debtAmount = $response->json('data.debt_amount');

        // 2. Make payment
        $paymentData = [
            'invoice_id' => $invoiceId,
            'amount' => $debtAmount,
            'method' => 'cash',
        ];

        $response = $this->actingAs($user)
            ->postJson('/payments', $paymentData);

        $response->assertStatus(201); // Created
        
        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'paid_amount' => $debtAmount,
            'status' => 'paid',
        ]);
        
        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoiceId,
            'amount' => $debtAmount,
            'method' => 'cash',
        ]);
    }
}
