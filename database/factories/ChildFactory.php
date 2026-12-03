<?php

namespace Database\Factories;

use App\Models\Child;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Child>
 */
class ChildFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'prenom' => fake()->firstName(),
            'avatar' => fake()->randomElement(array_keys(Child::AVATARS)),
            'pin_hash' => '1234',
            'niveau' => 'CM1',
        ];
    }
}
