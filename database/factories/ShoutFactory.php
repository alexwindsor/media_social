<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ShoutFactory extends Factory
{

    public function definition(): array
    {
        return [
            'user_id' => rand(1, 11),
            'private' => rand(0, 1),
            'text' => $this->faker->paragraphs(rand(1, 3), true),
            'created_at' => fake()->dateTimeBetween('-6 months')->format('Y-m-d H:i:s'),
        ];
    }

}