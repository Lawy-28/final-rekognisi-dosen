<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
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
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'auth_provider' => 'local',
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->afterMaking(function (\App\Models\User $user): void {
            $user->role = 'admin';
        });
    }

    public function tendik(): static
    {
        return $this->afterMaking(function (\App\Models\User $user): void {
            $user->role = 'tendik';
        });
    }

    public function penanggungJawab(): static
    {
        return $this->afterMaking(function (\App\Models\User $user): void {
            $user->role = 'penanggung_jawab';
        });
    }

    public function superAdmin(): static
    {
        return $this->afterMaking(function (\App\Models\User $user): void {
            $user->role = 'admin';
            $user->can_access_super_admin = true;
        });
    }
}
