<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'name' => fake()->name(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'postinger',
            'bio' => null,
            'location' => null,
            'api_key' => bin2hex(random_bytes(16)),
            'is_anonymous' => false,
        ];
    }

    public function postinger(): static
    {
        return $this->state(fn () => ['role' => 'postinger']);
    }

    public function spesialis(): static
    {
        return $this->state(fn () => ['role' => 'spesialis']);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => 'admin']);
    }
}
