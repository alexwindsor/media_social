<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class FriendFactory extends Factory
{

    public function definition(): array
    {
        return [
            'user_id' => 1,
            'friend_user_id' => 2,
            'accepted' => true
        ];
    }

}