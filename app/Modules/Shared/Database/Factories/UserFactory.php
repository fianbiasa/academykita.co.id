<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Database\Factories;

use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'role' => UserRole::Participant,
            'phone' => fake()->optional()->e164PhoneNumber(),
            'is_active' => true,
        ];
    }

    public function owner(): static
    {
        return $this->role(UserRole::Owner);
    }

    public function staff(): static
    {
        return $this->role(UserRole::Staff);
    }

    public function mentor(): static
    {
        return $this->role(UserRole::Mentor);
    }

    public function participant(): static
    {
        return $this->role(UserRole::Participant);
    }

    public function role(UserRole $role): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => $role,
            /*
             * Owner dan Staf lahir dengan 2FA aktif, apa pun jalan
             * pembuatannya. Di produksi mereka memang tidak dapat membuka
             * area kerja tanpa itu — lihat RequireTwoFactorForStaff — dan
             * akun uji tanpa 2FA berangkat dari keadaan yang mustahil.
             *
             * Diletakkan di role(), bukan di owner()/staff(), karena
             * sebagian pengujian memanggil role() langsung dan akan
             * terlewat. Pemaksaannya sendiri diuji lewat
             * withoutTwoFactor().
             */
            ...($role === UserRole::Owner || $role === UserRole::Staff
                ? [
                    'two_factor_secret' => encrypt('secret'),
                    'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
                    'two_factor_confirmed_at' => now(),
                ]
                : []),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Tanpa 2FA. Untuk menguji pemaksaannya sendiri.
     */
    public function withoutTwoFactor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
