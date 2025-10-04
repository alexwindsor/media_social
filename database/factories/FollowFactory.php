<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class FollowFactory extends Factory
{

    public function definition(): array
    {
        return [
            'user_id' => 1,
            'following_user_id' => 2
        ];
    }

}