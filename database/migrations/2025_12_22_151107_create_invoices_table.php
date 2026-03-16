<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g. INV-20251222-001
            $table->foreignId('booking_id')->nullable()->unique()->constrained('bookings')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            
            $table->decimal('subtotal_amount', 12, 2)->default(0); // Court fee + Items
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('deposit_applied', 12, 2)->default(0); // Deposit from booking
            $table->decimal('final_amount', 12, 2)->default(0); // Subtotal - Discount
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('debt_amount', 12, 2)->default(0); // Final - Paid - Deposit
            
            $table->string('status')->default('pending'); // pending, paid, partial, cancelled
            $table->timestamp('issued_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
