<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ShoutFactory extends Factory
{

    public function definition(): array
    {

        // do {
        //     $created_at = fake()->dateTimeBetween('-4 years')->format('Y-m-d H:i:s');
        // } while (str_starts_with($created_at, '2026-03-29 01'));



        return [
            'user_id' => rand(1, 11),
            'private' => rand(0, 1),
            'text' => $this->faker->paragraphs(rand(1, 3), true),
            'created_at' => fake()->dateTimeBetween('-4 years')->format('Y-m-d H:i:s'),
        ];
    }

}