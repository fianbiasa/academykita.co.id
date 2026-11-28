<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Contracts\PaymentInstruction;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Platform\Contracts\SettingStore;

/**
 * Transfer manual ke rekening resmi KITA.
 *
 * Tidak ada callback: status berubah hanya setelah staf memverifikasi bukti
 * transfer yang diunggah peserta.
 */
class ManualTransferGateway implements PaymentGateway
{
    public function __construct(private readonly SettingStore $settings) {}

    public function createPayment(Payment $payment): PaymentInstruction
    {
        return new PaymentInstruction(
            kind: 'bank_transfer',
            details: [
                'Bank' => (string) $this->settings->get('payment.bank_name'),
                'Nomor Rekening' => (string) $this->settings->get('payment.bank_account_number'),
                'Atas Nama' => (string) $this->settings->get('payment.bank_account_name'),
                'Nominal' => 'Rp '.number_format((float) $payment->total_amount, 0, ',', '.'),
                'Kode Invoice' => $payment->invoice_number,
            ],
            note: 'Transfer sesuai nominal di atas, lalu unggah bukti transfer. '
                .'Tim KITA memverifikasi dalam 1x24 jam kerja.',
        );
    }

    /**
     * Status transfer manual tidak dapat ditanyakan ke pihak mana pun —
     * kebenarannya ada di basis data kita sendiri.
     */
    public function checkStatus(Payment $payment): PaymentStatus
    {
        return $payment->status;
    }

    /**
     * Transfer manual tidak menerima callback. Selalu ditolak agar tidak ada
     * jalur yang bisa melunasi tagihan tanpa verifikasi staf.
     */
    public function verifyCallback(array $payload, ?string $signature): bool
    {
        return false;
    }
}
