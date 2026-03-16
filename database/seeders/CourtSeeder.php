<?php

namespace Database\Seeders;

use App\Models\Court;
use Illuminate\Database\Seeder;

class CourtSeeder extends Seeder
{
    public function run(): void
    {
        $courts = [
            ['name' => 'Sân 1', 'sort_order' => 1],
            ['name' => 'Sân 2', 'sort_order' => 2],
            ['name' => 'Sân 3', 'sort_order' => 3],
            ['name' => 'Sân 4', 'sort_order' => 4],
        ];

        foreach ($courts as $court) {
            Court::create(array_merge($court, [
                'sport_type' => 'badminton',
                'is_active' => true,
            ]));
        }
    }
}
