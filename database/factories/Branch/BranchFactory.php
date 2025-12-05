<?php

namespace Database\Factories\Branch;

use App\Models\Branch\Branch;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

class BranchFactory extends Factory
{
    protected $model = Branch::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'map_link' => null,
            'longitude' => $this->faker->longitude(),
            'latitude' => $this->faker->latitude(),
            'status' => 'active',
        ];
    }
}

