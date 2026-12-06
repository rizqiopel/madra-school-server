<?php

namespace Database\Factories;

use App\Enums\UserRole;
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

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Siswa,
            'is_active' => true,
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => ['role' => UserRole::SuperAdmin]);
    }

    public function admin(): static
    {
        return $this->superAdmin();
    }

    public function headmaster(): static
    {
        return $this->state(fn () => ['role' => UserRole::Headmaster]);
    }

    public function kepalaSekolah(): static
    {
        return $this->headmaster();
    }

    public function operator(): static
    {
        return $this->state(fn () => ['role' => UserRole::Operator]);
    }

    public function stafTu(): static
    {
        return $this->operator();
    }

    public function headOfAdministration(): static
    {
        return $this->state(fn () => ['role' => UserRole::HeadOfAdministration]);
    }

    public function teacher(): static
    {
        return $this->state(fn () => ['role' => UserRole::Teacher]);
    }

    public function guru(): static
    {
        return $this->teacher();
    }

    public function treasurer(): static
    {
        return $this->state(fn () => ['role' => UserRole::Treasurer]);
    }

    public function staff(): static
    {
        return $this->state(fn () => ['role' => UserRole::Staff]);
    }

    public function siswa(): static
    {
        return $this->state(fn () => ['role' => UserRole::Siswa]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function withTwoFactor(): static
    {
        return $this->state(fn () => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
