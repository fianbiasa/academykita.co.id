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

    /**
     * Peserta yang lengkap, seperti peserta sungguhan.
     *
     * Nomor WhatsApp, kota, dan alamat kini wajib diisi saat mendaftar,
     * dan peserta yang kehilangan ketiganya akan dialihkan ke halaman
     * pengisian sebelum dapat membuka apa pun. Factory yang menghasilkan
     * peserta setengah jadi membuat puluhan tes memeriksa pengalihan itu
     * alih-alih memeriksa hal yang sedang diujinya.
     *
     * Untuk menguji akun LAMA yang datanya kosong, pakai
     * `->role(UserRole::Participant)` yang tidak membawa kelengkapan ini.
     */
    public function participant(): static
    {
        return $this->role(UserRole::Participant)
            ->state(fn (array $attributes): array => ['phone' => '6281234567890'])
            ->afterCreating(function (User $user): void {
                $user->participantProfile()->create([
                    'city' => 'Yogyakarta',
                    'address' => 'Jl. Contoh No. 1',
                ]);
            });
    }

    public function role(UserRole $role): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => $role,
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
