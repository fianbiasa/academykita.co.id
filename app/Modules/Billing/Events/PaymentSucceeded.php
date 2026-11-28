<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Events;

use App\Modules\Billing\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dipancarkan ketika sebuah tagihan dinyatakan lunas.
 *
 * Billing tidak tahu apa yang dibayar — pendaftaran pelatihan, tiket event,
 * atau hal lain di masa depan. Modul yang memiliki objek itulah yang
 * mendengarkan dan mengurus konsekuensinya.
 */
class PaymentSucceeded
{
    use Dispatchable;

    public function __construct(public readonly Payment $payment) {}
}
