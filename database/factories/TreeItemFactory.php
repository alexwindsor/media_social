<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class TreeItemFactory extends Factory
{

    public function definition(): array
    {
        return [
            'title' => fake()->words(rand(1, 4), true),
            'content' => fake()->paragraphs(rand(1, 2), true)
        ];
    }

}