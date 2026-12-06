<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return ['username' => fake()->unique()->bothify('Pirate_####??'), 'email' => fake()->unique()->safeEmail(),
            'password' => fake()->password(16, 28)];
    }
}
