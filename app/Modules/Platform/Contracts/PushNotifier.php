<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Contracts;

/**
 * Pengiriman notifikasi dorong ke peramban.
 */
interface PushNotifier
{
    /**
     * @param  list<string>  $subscribers  Kosong berarti seluruh pelanggan situs
     * @param  list<array{title: string, url: string}>  $buttons
     * @return int|null Pengenal pesan dari penyedia, null bila tidak dikirim
     */
    public function send(
        string $title,
        string $url,
        ?string $body = null,
        array $subscribers = [],
        array $buttons = [],
    ): ?int;

    public function isConfigured(): bool;
}
