<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('sport_type')->default('badminton');
            $table->foreignId('court_id')->nullable()->constrained('courts')->nullOnDelete();
            $table->json('days_of_week')->nullable(); // [0, 1, ..., 6] (0=Sunday) or null for all
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('price_per_hour', 12, 2);
            $table->integer('priority')->default(0); // Higher priority overrides lower
            $table->string('name')->nullable(); // e.g. "Morning 5-8h", "Weekend Prime Time"
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
    }
};
