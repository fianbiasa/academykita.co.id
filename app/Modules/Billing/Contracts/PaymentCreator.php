<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Contracts;

use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Models\Payment;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * API publik modul Billing untuk menerbitkan tagihan.
 *
 * Modul lain memanggil antarmuka ini, bukan kelas Action-nya langsung.
 */
interface PaymentCreator
{
    /**
     * @return array{payment: Payment, instruction: PaymentInstruction}
     */
    public function handle(
        Model $payable,
        User $payer,
        float $amount,
        PaymentProvider $provider = PaymentProvider::Manual,
        ?int $expiresInHours = 48,
    ): array;
}
