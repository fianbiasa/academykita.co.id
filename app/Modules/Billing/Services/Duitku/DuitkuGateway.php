<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Services\Duitku;

use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Contracts\PaymentInstruction;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Exceptions\DuitkuRequestFailed;
use App\Modules\Billing\Models\Payment;

/**
 * Pembayaran online lewat Duitku POP.
 *
 * Peserta diarahkan ke halaman Duitku dan memilih sendiri metodenya di
 * sana — VA, QRIS, e-wallet, kartu — sehingga sistem kita tidak perlu
 * mengenal satu per satu metode pembayaran.
 */
class DuitkuGateway implements PaymentGateway
{
    /**
     * Batas panjang kolom menurut Duitku/Sanitizer.php pada SDK resminya.
     */
    private const MAX_PRODUCT_DETAILS = 255;

    private const MAX_ITEM_NAME = 50;

    private const MAX_VA_NAME = 20;

    /**
     * Batas atas masa berlaku invoice, dalam menit.
     *
     * Dokumentasi resmi tidak dapat dibaca (docs.duitku.com menolak akses
     * otomatis) dan SDK-nya hanya menyebut satuannya menit tanpa batas.
     * 24 jam dipakai sebagai angka aman; masa berlaku tagihan kita sendiri
     * tetap yang menentukan kapan peserta kehilangan kursinya.
     */
    private const MAX_EXPIRY_MINUTES = 1440;

    public function __construct(private readonly DuitkuClient $client) {}

    /**
     * Menerbitkan invoice, atau mengembalikan yang sudah ada.
     *
     * Halaman tagihan peserta memanggil metode ini pada setiap kali muat.
     * Tanpa penjagaan di bawah, setiap penyegaran halaman akan membuat
     * satu invoice Duitku baru untuk tagihan yang sama.
     */
    public function createPayment(Payment $payment): PaymentInstruction
    {
        if ($payment->payment_url !== null) {
            return $this->instruction($payment->payment_url);
        }

        $response = $this->client->createInvoice($this->payloadFor($payment));

        $paymentUrl = $response['paymentUrl'] ?? null;

        if (! is_string($paymentUrl) || $paymentUrl === '') {
            throw new DuitkuRequestFailed(
                'Duitku tidak mengembalikan tautan pembayaran.',
                providerCode: is_string($response['statusCode'] ?? null) ? $response['statusCode'] : null,
            );
        }

        $payment->update([
            'merchant_order_id' => $payment->invoice_number,
            'payment_url' => $paymentUrl,
            'gateway_reference' => is_string($response['reference'] ?? null) ? $response['reference'] : null,
            'raw_response' => $response,
        ]);

        return $this->instruction($paymentUrl);
    }

    /**
     * Keadaan tagihan menurut Duitku.
     *
     * Kode statusnya mengikuti SDK resmi: "00" lunas, "01" menunggu,
     * selebihnya gagal atau kedaluwarsa.
     */
    public function checkStatus(Payment $payment): PaymentStatus
    {
        $response = $this->client->transactionStatus(
            $payment->merchant_order_id ?? $payment->invoice_number,
        );

        return match ($response['statusCode'] ?? null) {
            '00' => PaymentStatus::Paid,
            '01' => PaymentStatus::Pending,
            default => PaymentStatus::Failed,
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifyCallback(array $payload, ?string $signature): bool
    {
        $merchantCode = $this->client->merchantCode();

        if ($merchantCode === null) {
            return false;
        }

        // Kode merchant yang dikirim harus kode kita sendiri. Tanpa
        // pemeriksaan ini, tanda tangan dihitung dari kode mana pun yang
        // ada di payload dan penyerang tinggal mengirim kode miliknya.
        if (($payload['merchantCode'] ?? null) !== $merchantCode) {
            return false;
        }

        $amount = $payload['amount'] ?? null;
        $merchantOrderId = $payload['merchantOrderId'] ?? null;

        if (! is_string($amount) || ! is_string($merchantOrderId)) {
            return false;
        }

        return $this->client->callbackSignatureMatches(
            $merchantCode,
            $amount,
            $merchantOrderId,
            $signature,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadFor(Payment $payment): array
    {
        $payer = $payment->payer;
        $label = 'Pembayaran '.$payment->invoice_number;

        return array_filter([
            'paymentAmount' => (int) round((float) $payment->total_amount),
            'merchantOrderId' => $payment->invoice_number,
            'productDetails' => mb_substr($label, 0, self::MAX_PRODUCT_DETAILS),
            'email' => $payer?->email,
            'customerVaName' => mb_substr((string) $payer?->name, 0, self::MAX_VA_NAME),
            'itemDetails' => [[
                'name' => mb_substr($label, 0, self::MAX_ITEM_NAME),
                'price' => (int) round((float) $payment->total_amount),
                'quantity' => 1,
            ]],
            /*
             * Dikirim HANYA bila peserta sudah memilih kanalnya. Tanpa
             * field ini Duitku menampilkan halaman pilihannya sendiri —
             * perilaku lama, yang tetap berlaku selama admin belum
             * menentukan kanal mana saja yang ditawarkan.
             */
            'paymentMethod' => $payment->method !== '' ? $payment->method : null,
            'callbackUrl' => route('webhook.duitku'),
            'returnUrl' => route('peserta.payments.show', $payment),
            'expiryPeriod' => $this->expiryMinutes($payment),
        ], fn (mixed $nilai): bool => $nilai !== null);
    }

    private function expiryMinutes(Payment $payment): int
    {
        if ($payment->expires_at === null) {
            return self::MAX_EXPIRY_MINUTES;
        }

        $minutes = (int) ceil(now()->diffInMinutes($payment->expires_at, false));

        return max(5, min($minutes, self::MAX_EXPIRY_MINUTES));
    }

    private function instruction(string $paymentUrl): PaymentInstruction
    {
        return new PaymentInstruction(
            kind: 'redirect',
            redirectUrl: $paymentUrl,
            note: 'Anda akan diarahkan ke halaman pembayaran Duitku. '
                .'Pilih metode pembayaran di sana — tagihan ini otomatis lunas setelah pembayaran diterima.',
        );
    }
}
