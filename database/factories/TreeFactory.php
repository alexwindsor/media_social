<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class TreeFactory extends Factory
{

    public function definition(): array
    {

        $name = fake()->unique()->words(rand(1,4), true);
        $slug = str_replace(' ', '_', $name);

        if (strlen($name) > 24) $name = substr($name, 0, 24);
        if (strlen($slug) > 16) $slug = substr($slug, 0, 16);

        return [
            'slug' => $slug,
            'name' => $name,
            'private' => rand(0,1),
        ];
    }

}