<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g. BK-20251222-001
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('court_id')->constrained('courts')->restrictOnDelete();
            
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            
            // reserved: just booked
            // checked_in: customer arrived
            // playing: currently playing
            // completed: finished playing, waiting for payment or paid
            // cancelled: cancelled
            // no_show: customer didn't show up
            $table->string('status')->default('reserved'); 
            
            $table->decimal('deposit_amount', 12, 2)->default(0);
            $table->text('note')->nullable();
            
            $table->timestamps();
            
            // Index for faster search and overlap check
            $table->index(['court_id', 'start_time', 'end_time']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
