<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Contracts;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;

/**
 * Kontrak penyedia pembayaran.
 *
 * Controller tidak pernah tahu sedang berbicara dengan penyedia yang mana.
 * Menambah penyedia baru berarti menambah satu implementasi, bukan menyentuh
 * alur pendaftaran.
 */
interface PaymentGateway
{
    public function createPayment(Payment $payment): PaymentInstruction;

    public function checkStatus(Payment $payment): PaymentStatus;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifyCallback(array $payload, ?string $signature): bool;
}
