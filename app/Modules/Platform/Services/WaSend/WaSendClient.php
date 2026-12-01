<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\WaSend;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Exceptions\WaSendRequestFailed;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Pembungkus HTTP untuk WaSend.
 *
 * Sumber: https://wasend.web.id/docs
 *   Base URL  : https://wasend.web.id/api/v1
 *   Autentikasi: header `X-API-Key`
 *   Kirim teks : POST /sessions/{session}/send/text  {to, text}
 *   Status     : GET  /sessions/{session}
 *
 * Kunci API dan nama session disimpan di tabel pengaturan dalam keadaan
 * terenkripsi, bukan di berkas .env — sama seperti kirim.id dan Duitku,
 * supaya dapat diganti dari panel admin tanpa menyentuh server.
 */
class WaSendClient
{
    public const BASE_URL = 'https://wasend.web.id/api/v1';

    public const API_KEY_SETTING = 'integration.wasend.api_key';

    public const SESSION_SETTING = 'integration.wasend.session';

    public const ENABLED_SETTING = 'integration.wasend.enabled';

    public function __construct(private readonly SettingStore $settings) {}

    public function isConfigured(): bool
    {
        return $this->apiKey() !== null && $this->session() !== null;
    }

    /**
     * Dimatikan dari panel admin tanpa menghapus kredensialnya.
     *
     * Berguna ketika kuota harian habis atau nomornya sedang bermasalah:
     * notifikasi berhenti seketika, dan kuncinya tidak perlu dicari lagi
     * saat hendak dinyalakan kembali.
     */
    public function isEnabled(): bool
    {
        return $this->isConfigured()
            && (string) $this->settings->get(self::ENABLED_SETTING) === '1';
    }

    public function session(): ?string
    {
        $value = $this->settings->get(self::SESSION_SETTING);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws WaSendRequestFailed
     */
    public function post(string $path, array $payload): array
    {
        return $this->handle(
            Http::withHeaders(['X-API-Key' => (string) $this->apiKey()])
                ->acceptJson()
                ->timeout(20)
                ->post($this->url($path), $payload)
        );
    }

    /**
     * @return array<string, mixed>
     *
     * @throws WaSendRequestFailed
     */
    public function get(string $path): array
    {
        return $this->handle(
            Http::withHeaders(['X-API-Key' => (string) $this->apiKey()])
                ->acceptJson()
                ->timeout(15)
                ->get($this->url($path))
        );
    }

    private function apiKey(): ?string
    {
        $value = $this->settings->get(self::API_KEY_SETTING);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function url(string $path): string
    {
        return self::BASE_URL.'/'.ltrim($path, '/');
    }

    /**
     * @return array<string, mixed>
     *
     * @throws WaSendRequestFailed
     */
    private function handle(Response $response): array
    {
        /** @var array<string, mixed> $body */
        $body = $response->json() ?? [];

        /*
         * WaSend memakai bendera `ok`, bukan hanya kode status. Respons
         * 200 yang membawa `"ok": false` tetap kegagalan — dan tanpa
         * pemeriksaan ini, pesan yang tidak terkirim akan tercatat
         * sebagai berhasil.
         */
        if ($response->successful() && ($body['ok'] ?? false) === true) {
            return is_array($body['data'] ?? null) ? $body['data'] : $body;
        }

        $retryAfter = $response->header('Retry-After');

        throw new WaSendRequestFailed(
            is_string($body['error'] ?? null)
                ? $body['error']
                : "Permintaan ke WaSend gagal dengan status {$response->status()}.",
            $response->status(),
            $retryAfter === '' ? null : (int) $retryAfter,
        );
    }
}
