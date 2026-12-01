<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Services\Duitku;

use App\Modules\Billing\Exceptions\DuitkuRequestFailed;
use App\Modules\Platform\Contracts\SettingStore;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Klien HTTP untuk Duitku POP.
 *
 * Kontraknya diambil dari SDK resmi Duitku sendiri
 * (https://github.com/duitkupg/duitku-php, `Duitku/Pop.php` dan
 * `Duitku/Config.php`), karena docs.duitku.com menolak akses otomatis.
 * Rumus tanda tangan di bawah ini disalin apa adanya dari sana.
 *
 * SDK itu sengaja tidak dipasang. Selain tidak punya satu pun versi rilis
 * bertag, ia mematikan verifikasi sertifikat TLS (`CURLOPT_SSL_VERIFYPEER`
 * diset FALSE) — pada jalur yang membawa kunci API dan nominal pembayaran.
 * Klien HTTP Laravel memverifikasi sertifikat secara bawaan.
 */
class DuitkuClient
{
    public const SANDBOX_URL = 'https://api-sandbox.duitku.com';

    public const PRODUCTION_URL = 'https://api-prod.duitku.com';

    /**
     * Daftar metode pembayaran tinggal di host yang BERBEDA dari API
     * transaksinya, dan memakai tanda tangan dengan rumus berbeda pula.
     * Menyamakannya dengan baseUrl() membuat permintaannya selalu 404.
     */
    public const SANDBOX_WEBAPI_URL = 'https://sandbox.duitku.com';

    public const PRODUCTION_WEBAPI_URL = 'https://passport.duitku.com';

    public const MERCHANT_CODE_SETTING = 'integration.duitku.merchant_code';

    public const API_KEY_SETTING = 'integration.duitku.api_key';

    public const SANDBOX_SETTING = 'integration.duitku.sandbox';

    public function __construct(private readonly SettingStore $settings) {}

    public function isConfigured(): bool
    {
        return $this->merchantCode() !== null && $this->apiKey() !== null;
    }

    public function merchantCode(): ?string
    {
        $value = $this->settings->get(self::MERCHANT_CODE_SETTING);

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function isSandbox(): bool
    {
        return (bool) $this->settings->get(self::SANDBOX_SETTING, true);
    }

    public function baseUrl(): string
    {
        return $this->isSandbox() ? self::SANDBOX_URL : self::PRODUCTION_URL;
    }

    /**
     * Metode pembayaran yang aktif di akun merchant, untuk nominal tertentu.
     *
     * Sumber: https://docs.duitku.com/api/id/#get-payment-method
     *   POST /webapi/api/merchant/paymentmethod/getpaymentmethod
     *   signature = sha256(merchantcode + amount + datetime + apiKey)
     *
     * Nominalnya ikut menentukan: sebagian kanal punya batas minimum dan
     * maksimum, sehingga daftar untuk tagihan lima juta tidak sama dengan
     * daftar untuk lima puluh ribu.
     *
     * @return array<string, mixed>
     *
     * @throws DuitkuRequestFailed
     */
    public function paymentMethods(int $amount): array
    {
        $datetime = now()->format('Y-m-d H:i:s');
        $merchantCode = (string) $this->merchantCode();

        $response = Http::acceptJson()
            ->asJson()
            ->timeout(20)
            ->connectTimeout(8)
            ->post($this->webapiUrl().'/webapi/api/merchant/paymentmethod/getpaymentmethod', [
                'merchantcode' => $merchantCode,
                'amount' => (string) $amount,
                'datetime' => $datetime,
                'signature' => hash('sha256', $merchantCode.$amount.$datetime.$this->apiKey()),
            ]);

        return $this->handle($response);
    }

    public function webapiUrl(): string
    {
        return $this->isSandbox() ? self::SANDBOX_WEBAPI_URL : self::PRODUCTION_WEBAPI_URL;
    }

    /**
     * Menerbitkan invoice Duitku POP.
     *
     * Tanda tangannya ada di header, bukan di badan permintaan, dan
     * dihitung dari stempel waktu milidetik — jadi setiap permintaan punya
     * tanda tangan yang berbeda.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws DuitkuRequestFailed
     */
    public function createInvoice(array $payload): array
    {
        $timestamp = (string) now()->getTimestampMs();
        $merchantCode = (string) $this->merchantCode();

        return $this->send('/api/merchant/createInvoice', $payload, [
            'x-duitku-signature' => hash('sha256', $merchantCode.$timestamp.$this->apiKey()),
            'x-duitku-timestamp' => $timestamp,
            'x-duitku-merchantcode' => $merchantCode,
        ]);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws DuitkuRequestFailed
     */
    public function transactionStatus(string $merchantOrderId): array
    {
        $merchantCode = (string) $this->merchantCode();

        return $this->send('/api/merchant/transactionStatus', [
            'merchantCode' => $merchantCode,
            'merchantOrderId' => $merchantOrderId,
            'signature' => md5($merchantCode.$merchantOrderId.$this->apiKey()),
        ]);
    }

    /**
     * Memeriksa tanda tangan callback.
     *
     * `$amount` harus berupa nilai mentah persis seperti yang dikirim
     * Duitku. Menormalkannya lebih dulu — membulatkan, menambah desimal,
     * membuang nol di depan — menghasilkan hash yang berbeda dan menolak
     * callback yang sebenarnya sah.
     *
     * Perbandingannya memakai hash_equals, bukan `==` seperti pada SDK
     * resmi, agar lama waktu penolakan tidak membocorkan berapa banyak
     * karakter awal tanda tangan yang sudah tertebak.
     */
    public function callbackSignatureMatches(
        string $merchantCode,
        string $amount,
        string $merchantOrderId,
        ?string $signature,
    ): bool {
        if ($signature === null || $signature === '') {
            return false;
        }

        $expected = md5($merchantCode.$amount.$merchantOrderId.$this->apiKey());

        return hash_equals($expected, $signature);
    }

    private function apiKey(): ?string
    {
        $value = $this->settings->get(self::API_KEY_SETTING);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     *
     * @throws DuitkuRequestFailed
     */
    private function send(string $path, array $payload, array $headers = []): array
    {
        $response = Http::withHeaders($headers)
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->connectTimeout(8)
            ->post($this->baseUrl().$path, $payload);

        return $this->handle($response);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws DuitkuRequestFailed
     */
    private function handle(Response $response): array
    {
        /** @var array<string, mixed> $body */
        $body = $response->json() ?? [];

        if (! $response->successful()) {
            throw new DuitkuRequestFailed(
                is_string($body['Message'] ?? null)
                    ? $body['Message']
                    : (is_string($body['statusMessage'] ?? null)
                        ? $body['statusMessage']
                        : "Permintaan ke Duitku gagal dengan status {$response->status()}."),
                $response->status(),
                is_string($body['statusCode'] ?? null) ? $body['statusCode'] : null,
            );
        }

        return $body;
    }
}
