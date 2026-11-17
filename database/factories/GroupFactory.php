<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class GroupFactory extends Factory
{

    public function definition(): array
    {

        return [
            'owner_id' => 1,
            'name' => $this->faker->unique()->words(rand(1, 4), true),
            'description' => $this->faker->paragraphs(rand(1, 3), true),
            'private' => rand(0, 1) === 1,
        ];
    }

}