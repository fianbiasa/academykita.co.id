<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Database\Factories;

use App\Modules\Certification\Enums\CertificateIssuer;
use App\Modules\Certification\Enums\CertificateStatus;
use App\Modules\Certification\Enums\CertificateType;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'certificate_number' => 'KITA/UMUM/'.now()->year.'/'.fake()->unique()->numerify('######'),
            'verification_token' => Str::random(32),
            'user_id' => User::factory()->participant(),
            'type' => CertificateType::Pelatihan,
            'issuer' => CertificateIssuer::Kita,
            'holder_name' => fake()->name(),
            'scheme_name' => 'Pelatihan Contoh',
            'issued_at' => now()->toDateString(),
            'status' => CertificateStatus::Issued,
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => CertificateStatus::Revoked,
            'revoked_at' => now(),
            'revocation_reason' => 'Data peserta tidak sesuai.',
        ]);
    }

    public function expiring(string $date): static
    {
        return $this->state(fn (array $attributes): array => ['valid_until' => $date]);
    }
}
