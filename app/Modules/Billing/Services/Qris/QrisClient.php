<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Services\Qris;

use App\Modules\Billing\Exceptions\QrisRequestFailed;
use App\Modules\Platform\Contracts\SettingStore;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Klien HTTP untuk QRIS Gateway.
 *
 * Kontraknya diambil dari dokumentasi resminya,
 * https://qris.academykita.co.id/docs, yang dapat dibaca tanpa akun.
 *
 * Gateway ini menerbitkan QRIS dinamis di atas akun GoPay Merchant dan
 * membedakan tiap tagihan lewat kode unik Rp 1–999 yang DITAMBAHKAN pada
 * harganya. Karena itu nominal yang harus dibayar pembeli selalu
 * `base_amount + unique_code`, bukan harga yang kita kirim — perbedaan
 * yang menentukan baik tulisan di layar peserta maupun pencocokan
 * nominal saat webhook tiba.
 */
class QrisClient
{
    public const API_KEY_SETTING = 'integration.qris.api_key';

    public const WEBHOOK_SECRET_SETTING = 'integration.qris.webhook_secret';

    public const BASE_URL_SETTING = 'integration.qris.base_url';

    public const DEFAULT_BASE_URL = 'https://qris.academykita.co.id/api/v1';

    /**
     * Batas nominal menurut dokumentasi: 1 sampai 9.999.001 rupiah.
     *
     * Diperiksa sebelum permintaan dikirim. Jawaban 422 dari gateway
     * hanya berbunyi "input tidak valid", sedangkan di sini kita masih
     * tahu tagihan mana yang nominalnya di luar jangkauan.
     */
    public const MIN_AMOUNT = 1;

    public const MAX_AMOUNT = 9_999_001;

    /**
     * Umur maksimum sebuah webhook, dalam detik.
     *
     * Tanda tangan saja tidak melindungi dari pemutaran ulang: siapa pun
     * yang pernah menyadap satu webhook sah dapat mengirimkannya lagi
     * kapan saja. Stempel waktu ikut ditandatangani, jadi menolak yang
     * sudah basi menutup celah itu. Angkanya mengikuti contoh resmi.
     */
    public const WEBHOOK_TOLERANCE_SECONDS = 300;

    public function __construct(private readonly SettingStore $settings) {}

    /**
     * Gateway hanya dapat memanggil API bila kunci API-nya terisi.
     *
     * Webhook secret TIDAK ikut menentukan: tagihan tetap dapat
     * diterbitkan tanpanya, dan pelunasannya tersusul oleh rekonsiliasi
     * terjadwal. Kebalikannya yang berbahaya — menerima webhook tanpa
     * secret — ditolak di tempat lain.
     */
    public function isConfigured(): bool
    {
        return $this->apiKey() !== null;
    }

    public function hasWebhookSecret(): bool
    {
        return $this->webhookSecret() !== null;
    }

    public function baseUrl(): string
    {
        $value = $this->settings->get(self::BASE_URL_SETTING);

        $url = is_string($value) && $value !== '' ? $value : self::DEFAULT_BASE_URL;

        return rtrim($url, '/');
    }

    /**
     * Health check tinggal DI LUAR prefiks versi: `/api/health`, bukan
     * `/api/v1/health`. Menyusunnya dari baseUrl tanpa membuang `/v1`
     * menghasilkan 404 yang terbaca seperti gateway sedang mati.
     */
    public function healthUrl(): string
    {
        $base = $this->baseUrl();

        return preg_replace('#/v\d+$#', '', $base).'/health';
    }

    /**
     * Menerbitkan satu tagihan QRIS.
     *
     * `Idempotency-Key` wajib diisi pemanggil, bukan opsional seperti
     * pada dokumentasi: permintaan yang terputus setelah gateway
     * membuat tagihan tidak meninggalkan jejak apa pun di pihak kita,
     * dan tanpa key itu percobaan berikutnya menerbitkan tagihan kedua
     * untuk pesanan yang sama.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed> Objek payment dari kunci `data`
     *
     * @throws QrisRequestFailed
     */
    public function createPayment(array $payload, string $idempotencyKey): array
    {
        $response = $this->request()
            ->withHeaders(['Idempotency-Key' => mb_substr($idempotencyKey, 0, 255)])
            ->post($this->baseUrl().'/payments', $payload);

        return $this->data($response);
    }

    /**
     * Keadaan terbaru sebuah tagihan.
     *
     * Selama tagihan masih `pending`, gateway membaca GoPay Merchant
     * lebih dulu sebelum menjawab — jadi panggilan ini lebih lambat
     * daripada pembacaan basis data biasa dan tidak boleh dipakai pada
     * setiap pemuatan halaman.
     *
     * @return array<string, mixed>
     *
     * @throws QrisRequestFailed
     */
    public function payment(string $reference): array
    {
        $response = $this->request()->get($this->baseUrl().'/payments/'.rawurlencode($reference));

        return $this->data($response);
    }

    /**
     * Kesiapan gateway: basis data, penjadwal, sesi GoPay, dan QRIS statis.
     *
     * Tanpa kunci API — endpoint ini memang dimaksudkan untuk uptime
     * monitor. Jawaban 503 bukan galat transportasi melainkan laporan
     * yang sah, sehingga badannya tetap dikembalikan.
     *
     * @return array{ok: bool, status: string, checks: array<string, string>}
     *
     * @throws QrisRequestFailed
     */
    public function health(): array
    {
        try {
            $response = Http::acceptJson()
                ->timeout(15)
                ->connectTimeout(8)
                ->get($this->healthUrl());
        } catch (ConnectionException $exception) {
            throw new QrisRequestFailed(
                'Gateway QRIS tidak dapat dihubungi: '.$exception->getMessage(),
            );
        }

        /** @var array<string, mixed> $body */
        $body = $response->json() ?? [];

        if (! $response->successful() && $response->status() !== 503) {
            throw $this->failure($response, $body);
        }

        $checks = [];

        foreach (is_array($body['checks'] ?? null) ? $body['checks'] : [] as $name => $state) {
            if (is_string($name) && is_scalar($state)) {
                $checks[mb_substr($name, 0, 40)] = mb_substr((string) $state, 0, 40);
            }
        }

        return [
            'ok' => $response->successful(),
            'status' => is_string($body['status'] ?? null)
                ? $body['status']
                : ($response->successful() ? 'ok' : 'failing'),
            'checks' => $checks,
        ];
    }

    /**
     * Apakah tanda tangan sebuah webhook benar.
     *
     * Rumusnya `HMAC-SHA256({timestamp}.{raw body})` dengan webhook
     * secret sebagai kunci. Badannya harus MENTAH: menyusun ulang JSON
     * dari array hasil decode mengubah urutan kunci, spasi, dan escaping,
     * sehingga tanda tangan yang sah pun tidak akan pernah cocok.
     *
     * Header lama `X-Signature` sengaja tidak diterima. Ia hanya menutupi
     * badan tanpa stempel waktu, sehingga webhook yang pernah tersadap
     * dapat dikirim ulang selamanya.
     */
    public function webhookSignatureMatches(
        ?string $timestamp,
        string $rawBody,
        ?string $signature,
    ): bool {
        $secret = $this->webhookSecret();

        if ($secret === null || $signature === null || $signature === '') {
            return false;
        }

        if ($timestamp === null || ! ctype_digit($timestamp)) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > self::WEBHOOK_TOLERANCE_SECONDS) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);

        return hash_equals($expected, $signature);
    }

    private function apiKey(): ?string
    {
        $value = $this->settings->get(self::API_KEY_SETTING);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function webhookSecret(): ?string
    {
        $value = $this->settings->get(self::WEBHOOK_SECRET_SETTING);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Permintaan yang sudah berisi kunci API dan aturan percobaan ulang.
     *
     * Yang diulang HANYA kegagalan sambungan dan galat 5xx. Jawaban 4xx
     * — 401 kunci salah, 409 key terpakai, 422 input keliru — tidak akan
     * berubah hasilnya betapa pun seringnya diulang, dan 429 justru
     * memburuk. Pengulangannya aman karena setiap penerbitan tagihan
     * membawa `Idempotency-Key`.
     */
    private function request(): PendingRequest
    {
        return Http::withHeaders(['X-Api-Key' => (string) $this->apiKey()])
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->connectTimeout(8)
            ->retry(3, 400, function (Throwable $exception): bool {
                if ($exception instanceof ConnectionException) {
                    return true;
                }

                return $exception instanceof RequestException
                    && $exception->response->serverError();
            }, throw: false);
    }

    /**
     * Objek payment dari sebuah jawaban yang berhasil.
     *
     * @return array<string, mixed>
     *
     * @throws QrisRequestFailed
     */
    private function data(Response $response): array
    {
        /** @var array<string, mixed> $body */
        $body = $response->json() ?? [];

        if (! $response->successful()) {
            throw $this->failure($response, $body);
        }

        $data = $body['data'] ?? null;

        if (! is_array($data)) {
            throw new QrisRequestFailed(
                'Gateway QRIS menjawab tanpa objek pembayaran.',
                $response->status(),
            );
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function failure(Response $response, array $body): QrisRequestFailed
    {
        $status = $response->status();

        $message = is_string($body['message'] ?? null) && $body['message'] !== ''
            ? $body['message']
            : $this->describe($status);

        $exception = new QrisRequestFailed($message, $status);

        foreach (is_array($body['errors'] ?? null) ? $body['errors'] : [] as $field => $messages) {
            if (is_string($field) && is_array($messages)) {
                $exception->errors[$field] = array_values(array_filter($messages, 'is_string'));
            }
        }

        return $exception;
    }

    /**
     * Arti tiap status menurut dokumentasi, untuk jawaban yang tidak
     * membawa pesan sendiri.
     */
    private function describe(int $status): string
    {
        return match ($status) {
            401 => 'Kunci API QRIS kosong atau salah.',
            403 => 'Lisensi gateway QRIS sedang tidak aktif, sehingga tagihan baru tidak dapat dibuat.',
            404 => 'Tagihan QRIS tidak ditemukan; mungkin sudah dihapus setelah 30 hari.',
            409 => 'Kunci idempotensi sudah dipakai untuk tagihan dengan isi berbeda.',
            429 => 'Terlalu banyak permintaan ke gateway QRIS. Coba beberapa saat lagi.',
            503 => 'Gateway QRIS belum dapat membuat tagihan, misalnya karena seluruh kode unik untuk nominal itu sedang terpakai.',
            default => "Permintaan ke gateway QRIS gagal dengan status {$status}.",
        };
    }
}
