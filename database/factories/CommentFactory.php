<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CommentFactory extends Factory
{

    public function definition(): array
    {
        return [
            'user_id' => 1,
            'text' => $this->faker->paragraphs(1, true),
        ];
    }

}