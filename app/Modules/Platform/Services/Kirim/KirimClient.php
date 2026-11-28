<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\Kirim;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Exceptions\KirimRequestFailed;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Klien HTTP untuk api.kirim.id.
 *
 * Sumber: https://panduan.kirim.id/email/developer/autentikasi-api-key
 *   Base URL  : https://api.kirim.id/v1 (hanya HTTPS)
 *   Autentikasi: header Authorization: Bearer <api key>
 *   Format key: "api_kirim" diikuti 32 huruf/angka
 *   Batas     : 60 permintaan per menit per kunci
 */
class KirimClient
{
    public const BASE_URL = 'https://api.kirim.id/v1';

    public const API_KEY_SETTING = 'integration.kirim.api_key';

    public function __construct(private readonly SettingStore $settings) {}

    public function isConfigured(): bool
    {
        return $this->apiKey() !== null;
    }

    public function apiKey(): ?string
    {
        $key = $this->settings->get(self::API_KEY_SETTING);

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     *
     * @throws KirimRequestFailed
     */
    public function post(string $path, array $payload, array $headers = []): array
    {
        return $this->handle($this->request($headers)->post($this->url($path), $payload));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     *
     * @throws KirimRequestFailed
     */
    public function get(string $path, array $query = []): array
    {
        return $this->handle($this->request()->get($this->url($path), $query));
    }

    /**
     * @return array<string, mixed>
     *
     * @throws KirimRequestFailed
     */
    public function delete(string $path): array
    {
        return $this->handle($this->request()->delete($this->url($path)));
    }

    /**
     * Memeriksa koneksi dan sisa kuota. Tidak memotong koin.
     *
     * @return array<string, mixed>
     */
    public function account(): array
    {
        return $this->get('/account');
    }

    private function url(string $path): string
    {
        return self::BASE_URL.'/'.ltrim($path, '/');
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function request(array $headers = []): PendingRequest
    {
        return Http::withToken((string) $this->apiKey())
            ->withHeaders($headers)
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->connectTimeout(8);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws KirimRequestFailed
     */
    private function handle(Response $response): array
    {
        if ($response->successful()) {
            /** @var array<string, mixed> $data */
            $data = $response->json() ?? [];

            return $data;
        }

        /** @var array<string, mixed> $body */
        $body = $response->json() ?? [];

        $retryAfter = $response->header('Retry-After');

        throw new KirimRequestFailed(
            is_string($body['message'] ?? null)
                ? $body['message']
                : "Permintaan ke kirim.id gagal dengan status {$response->status()}.",
            $response->status(),
            is_array($body['errors'] ?? null) ? $body['errors'] : [],
            $retryAfter === '' ? null : (int) $retryAfter,
        );
    }
}
