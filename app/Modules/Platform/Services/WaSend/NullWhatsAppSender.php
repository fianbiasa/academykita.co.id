<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\WaSend;

use App\Modules\Platform\Contracts\WhatsAppSender;

/**
 * Pengirim yang tidak mengirim apa pun.
 *
 * Dipakai di lingkungan pengujian dan pengembangan, supaya menjalankan
 * seeder atau tes tidak pernah mengirim WhatsApp sungguhan ke nomor
 * orang.
 */
class NullWhatsAppSender implements WhatsAppSender
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function send(string $to, string $text): ?string
    {
        return null;
    }

    public function status(): array
    {
        return ['connected' => false, 'status' => 'DISABLED'];
    }
}
