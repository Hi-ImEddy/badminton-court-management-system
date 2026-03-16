<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('now', '+1 week');
        $end = (clone $start)->modify('+1 hour');

        return [
            'code' => 'BK-' . fake()->unique()->regexify('[A-Z0-9]{8}'),
            'court_id' => \App\Models\Court::factory(),
            'customer_id' => \App\Models\Customer::factory(),
            'start_time' => $start,
            'end_time' => $end,
            'status' => 'reserved',
            'deposit_amount' => 0,
            'note' => fake()->sentence(),
        ];
    }
}
