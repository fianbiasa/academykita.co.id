<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Contracts;

/**
 * Cara peserta menyelesaikan sebuah pembayaran.
 *
 * Bentuknya sengaja netral agar transfer manual (nomor rekening) dan
 * gateway (URL pembayaran, VA, QRIS) dapat diwakili struktur yang sama.
 */
final readonly class PaymentInstruction
{
    /**
     * @param  array<string, string>  $details  Pasangan label-nilai untuk ditampilkan
     */
    public function __construct(
        public string $kind,
        public array $details = [],
        public ?string $redirectUrl = null,
        public ?string $qrisPayload = null,
        public ?string $note = null,
    ) {}
}
