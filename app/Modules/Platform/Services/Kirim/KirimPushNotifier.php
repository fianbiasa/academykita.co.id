<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\Kirim;

use App\Modules\Platform\Contracts\PushNotifier;
use App\Modules\Platform\Contracts\SettingStore;

/**
 * Notifikasi dorong lewat POST /v1/notif/messages.
 *
 * Sumber: https://panduan.kirim.id/notif/developer/api-notifikasi
 *   Wajib: site (kode situs), title, url
 *   Opsional: body, buttons (maks 2), subscribers (maks 500), name
 *   Sukses 202 dengan {"data": {"id": ..., ...}, "meta": {...}}
 *
 * Catatan: tanpa `subscribers`, kiriman dihitung sebagai kampanye ke seluruh
 * pelanggan dan dibatasi 5 kali per situs per hari.
 */
class KirimPushNotifier implements PushNotifier
{
    public function __construct(
        private readonly KirimClient $client,
        private readonly SettingStore $settings,
    ) {}

    public function isConfigured(): bool
    {
        return $this->client->isConfigured() && $this->siteCode() !== null;
    }

    public function send(
        string $title,
        string $url,
        ?string $body = null,
        array $subscribers = [],
        array $buttons = [],
    ): ?int {
        $payload = array_filter([
            'site' => $this->siteCode(),
            'title' => mb_substr($title, 0, 80),
            'body' => $body === null ? null : mb_substr($body, 0, 240),
            'url' => $url,
            'subscribers' => $subscribers === [] ? null : array_slice($subscribers, 0, 500),
            'buttons' => $buttons === [] ? null : array_slice($buttons, 0, 2),
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        $response = $this->client->post('/notif/messages', $payload);

        $id = $response['data']['id'] ?? null;

        return is_numeric($id) ? (int) $id : null;
    }

    private function siteCode(): ?string
    {
        $value = $this->settings->get('integration.kirim.notif_site');

        return is_string($value) && $value !== '' ? $value : null;
    }
}
