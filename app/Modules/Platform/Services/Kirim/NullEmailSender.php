<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\Kirim;

use App\Modules\Platform\Contracts\EmailSender;
use Illuminate\Support\Facades\Log;

/**
 * Pengganti saat integrasi kirim.id belum dikonfigurasi.
 *
 * Tanpa ini, pengembangan lokal dan pengujian akan bergantung pada layanan
 * luar — dan setiap alur yang mengirim notifikasi gagal hanya karena kunci
 * API belum diisi.
 */
class NullEmailSender implements EmailSender
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function send(
        string $to,
        string $subject,
        string $html,
        ?string $idempotencyKey = null,
        array $metadata = [],
        array $attachments = [],
    ): ?string {
        Log::warning('Email tidak dikirim: integrasi kirim.id belum dikonfigurasi.', [
            'to' => $to,
            'subject' => $subject,
        ]);

        return null;
    }
}
