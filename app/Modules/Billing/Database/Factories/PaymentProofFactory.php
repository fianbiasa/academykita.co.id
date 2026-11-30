<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Database\Factories;

use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Shared\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentProof>
 */
class PaymentProofFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(),
            'file_path' => 'bukti/'.Str::random(40).'.jpg',
            'original_name' => 'bukti-transfer.jpg',
            'sender_name' => fake()->name(),
            'sender_bank' => 'Bank Rakyat Indonesia (BRI)',
            'transferred_at' => now()->subDay(),
            'amount' => 1_000_000,
            'status' => ReviewStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReviewStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(string $reason = 'Nominal tidak sesuai.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReviewStatus::Rejected,
            'rejection_reason' => $reason,
            'reviewed_at' => now(),
        ]);
    }
}
