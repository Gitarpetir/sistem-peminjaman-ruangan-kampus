<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'username' => fake()->unique()->numerify('2410817#####'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password-uji-15-karakter'),
            'role' => User::ROLE_MAHASISWA,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['username' => 'admin', 'role' => User::ROLE_ADMIN]);
    }

    public function dosen(): static
    {
        return $this->state(fn () => [
            'username' => fake()->unique()->numerify('19##############'),
            'role' => User::ROLE_DOSEN,
        ]);
    }

    public function belumAktif(): static
    {
        return $this->state(fn () => ['password' => null]);
    }
}
