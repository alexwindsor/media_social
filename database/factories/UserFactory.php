<?php

namespace Database\Factories;

use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\UserPreference;

class UserFactory extends Factory
{

    public function definition(): array
    {

        $username = fake()->unique()->username();

        return [
            'username' => $username,
            'email' => $username . '@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'remember_token' => Str::random(10),
            'created_at' => fake()->dateTimeBetween('-1 year', '-6 months')->format('Y-m-d H:i:s'),
        ];
    }

    public function configure()
    {
        return $this->afterCreating(function (User $user) {
            UserPreference::factory()->create([
                'user_id' => $user->id,
                'shouts_privacy_default' => rand(0, 1),
                'show_email' => rand(0, 2),
                'show_profile' => rand(0, 1),
                'show_friends' => rand(0, 2),
                'show_followers' => rand(0, 1),
                'show_following' => rand(0, 1),
                'show_saves' => rand(0, 1),
            ]);

            // one in every three users have written a profile
            if (rand(0, 2) === 1) {

                UserProfile::factory()->create([
                    'user_id' => $user->id,
                    'text' => fake()->paragraphs(rand(1,4), true)
                ]);

            }
        });
    }


    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
