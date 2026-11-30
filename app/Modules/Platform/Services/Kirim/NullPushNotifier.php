<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\Kirim;

use App\Modules\Platform\Contracts\PushNotifier;
use Illuminate\Support\Facades\Log;

/**
 * Pengganti notifikasi dorong saat integrasi belum dikonfigurasi.
 */
class NullPushNotifier implements PushNotifier
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function send(
        string $title,
        string $url,
        ?string $body = null,
        array $subscribers = [],
        array $buttons = [],
    ): ?int {
        Log::warning('Notifikasi dorong tidak dikirim: integrasi kirim.id belum dikonfigurasi.', [
            'title' => $title,
        ]);

        return null;
    }
}
