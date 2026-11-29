<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\CallbackStatus;
use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentCallback;
use App\Modules\Billing\Services\PaymentGatewayManager;
use Illuminate\Support\Facades\DB;

/**
 * Memproses satu callback dari payment gateway.
 *
 * Setiap callback dicatat apa adanya — termasuk yang ditolak — karena
 * catatan itulah satu-satunya bukti saat terjadi sengketa dengan penyedia
 * pembayaran.
 *
 * Pelunasan dijalankan di dalam transaksi dengan baris tagihan terkunci.
 * Gateway mengirim ulang callback yang tidak dijawab, sehingga dua
 * callback untuk tagihan yang sama bisa tiba bersamaan; tanpa kunci,
 * keduanya membaca status "belum lunas" dan event PaymentSucceeded
 * dipancarkan dua kali.
 */
class RecordGatewayCallback
{
    /**
     * Kolom yang disimpan dari badan callback.
     *
     * Sumber: Duitku/Config.php pada SDK resmi Duitku. Pengirim yang tidak
     * jujur bisa melampirkan kolom sebanyak apa pun; membatasi jumlah dan
     * panjangnya menjaga kolom JSON tidak dipakai menggelembungkan basis
     * data.
     */
    private const MAX_FIELDS = 40;

    private const MAX_VALUE_LENGTH = 500;

    public function __construct(private readonly PaymentGatewayManager $gateways) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(PaymentProvider $provider, array $payload, ?string $ipAddress): CallbackStatus
    {
        $payload = $this->sanitise($payload);

        $signature = $this->string($payload, 'signature');
        $merchantOrderId = $this->string($payload, 'merchantOrderId');

        $isValid = $this->gateways->for($provider)->verifyCallback($payload, $signature);

        return DB::transaction(function () use (
            $provider,
            $payload,
            $ipAddress,
            $signature,
            $merchantOrderId,
            $isValid,
        ): CallbackStatus {
            $payment = $merchantOrderId === null ? null : $this->lockPayment($merchantOrderId);

            $status = $this->resolve($isValid, $payment, $payload);

            PaymentCallback::create([
                'payment_id' => $payment?->getKey(),
                'provider' => $provider->value,
                'merchant_order_id' => $merchantOrderId,
                'signature' => $signature === null ? null : mb_substr($signature, 0, 200),
                'is_signature_valid' => $isValid,
                'payload' => $payload,
                'ip_address' => $ipAddress,
                'status' => $status,
                'processed_at' => $status === CallbackStatus::Processed ? now() : null,
            ]);

            return $status;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolve(bool $isValid, ?Payment $payment, array $payload): CallbackStatus
    {
        if (! $isValid || $payment === null) {
            return CallbackStatus::RejectedInvalid;
        }

        // Tagihan yang sudah lunas tidak diproses lagi. Inilah yang membuat
        // pengiriman ulang callback — dan pemutaran ulang callback lama oleh
        // penyerang — tidak berakibat apa-apa.
        if ($payment->status === PaymentStatus::Paid) {
            return CallbackStatus::IgnoredDuplicate;
        }

        $amount = $this->string($payload, 'amount');

        if ($amount === null || ! $payment->amountMatches($amount)) {
            return CallbackStatus::AmountMismatch;
        }

        /*
         * Tanda tangan Duitku hanya menutupi merchantCode, amount, dan
         * merchantOrderId — resultCode tidak ikut ditandatangani. Yang
         * dibuktikan tanda tangan itu adalah pengirimnya memegang kunci
         * API, jadi seluruh badan callback berasal dari Duitku. Yang
         * tersisa adalah pemutaran ulang callback lama, dan itu sudah
         * ditahan pemeriksaan "sudah lunas" di atas.
         */
        if ($this->string($payload, 'resultCode') !== '00') {
            return CallbackStatus::Received;
        }

        $payment->update([
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
            'method' => $this->string($payload, 'paymentCode'),
            'gateway_reference' => $this->string($payload, 'reference') ?? $payment->gateway_reference,
        ]);

        PaymentSucceeded::dispatch($payment);

        return CallbackStatus::Processed;
    }

    private function lockPayment(string $merchantOrderId): ?Payment
    {
        return Payment::where('merchant_order_id', $merchantOrderId)->lockForUpdate()->first()
            ?? Payment::where('invoice_number', $merchantOrderId)->lockForUpdate()->first();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function string(array $payload, string $key): ?string
    {
        $value = $payload[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function sanitise(array $payload): array
    {
        $clean = [];

        foreach ($payload as $key => $value) {
            if (count($clean) >= self::MAX_FIELDS) {
                break;
            }

            if (! is_scalar($value) && $value !== null) {
                continue;
            }

            $clean[mb_substr((string) $key, 0, 60)] = is_string($value)
                ? mb_substr($value, 0, self::MAX_VALUE_LENGTH)
                : $value;
        }

        return $clean;
    }
}
