<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Models\Branch\Branch;
use App\Models\Form;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

class VisitFactory extends Factory
{
    protected $model = Visit::class;

    public function definition(): array
    {
        $branch = Branch::factory()->create();
        
        return [
            'client_id' => $branch->client_id,
            'branch_id' => $branch->id,
            'form_id' => Form::factory(),
            'admin_id' => Admin::factory(),
            'check_in' => $this->faker->dateTimeBetween('-1 month', 'now'),
            'check_out' => null,
            'notes' => $this->faker->optional()->sentence(),
            'status' => $this->faker->randomElement(['in_progress', 'completed', 'cancelled']),
            'created_by' => Admin::factory(),
        ];
    }
}

