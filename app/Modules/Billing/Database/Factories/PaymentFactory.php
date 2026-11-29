<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Database\Factories;

use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Objek yang dibayar secara bawaan adalah User.
     *
     * Billing memang tidak tahu apa yang dibayar — relasinya polimorfik.
     * Tes yang menguji pembayaran pendaftaran memakai forPayable().
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->numberBetween(3_000_000, 9_000_000);
        $payer = User::factory()->participant();

        return [
            'invoice_number' => 'INV-'.now()->year.'-'.fake()->unique()->numerify('######'),
            'payable_type' => (new User)->getMorphClass(),
            'payable_id' => $payer,
            'user_id' => $payer,
            'provider' => PaymentProvider::Manual,
            'amount' => $amount,
            'fee_amount' => 0,
            'total_amount' => $amount,
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addDays(2),
        ];
    }

    public function forPayable(Model $payable): static
    {
        return $this->state(fn (array $attributes): array => [
            'payable_type' => $payable->getMorphClass(),
            'payable_id' => $payable->getKey(),
        ]);
    }

    public function status(PaymentStatus $status): static
    {
        return $this->state(fn (array $attributes): array => ['status' => $status]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);
    }
}
