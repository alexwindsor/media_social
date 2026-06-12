<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SaveFactory extends Factory
{

    public function definition(): array
    {
        return [
            'user_id' => rand(1, 10),
            'shout_id' => rand(0, 1)
        ];
    }

}