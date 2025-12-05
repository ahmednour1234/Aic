<?php

namespace Database\Factories;

use App\Models\Form;
use Illuminate\Database\Eloquent\Factories\Factory;

class FormFactory extends Factory
{
    protected $model = Form::class;

    public function definition(): array
    {
        return [
            'title' => [
                'en' => $this->faker->sentence(3),
                'ar' => 'نموذج اختبار',
            ],
            'description' => [
                'en' => $this->faker->sentence(10),
                'ar' => 'وصف النموذج',
            ],
            'languages' => ['en', 'ar'],
            'is_active' => true,
            'has_pass_fail' => false,
            'show_scores_in_client_view' => true,
            'show_section_field_scores_in_client_view' => true,
            'created_by' => \App\Models\Admin::factory(),
        ];
    }
}

