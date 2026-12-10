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
use App\Modules\Billing\Services\Qris\QrisClient;
use App\Modules\Billing\Services\Qris\QrisGateway;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Memproses satu webhook dari QRIS Gateway.
 *
 * Terpisah dari RecordGatewayCallback milik Duitku dengan sengaja.
 * Bentuknya berbeda pada tiga hal yang semuanya menyangkut keamanan:
 * tanda tangannya menutupi BADAN MENTAH beserta stempel waktu di header
 * (bukan pasangan kolom di dalam payload), payload-nya bersarang di bawah
 * `data`, dan nominal yang dilaporkan sudah ditambahi kode unik gateway
 * sehingga tidak pernah sama dengan nilai tagihan kita.
 *
 * Pelunasan dijalankan di dalam transaksi dengan baris tagihan terkunci:
 * gateway mengirim ulang webhook yang tidak dijawab 2xx, dan dua
 * pengiriman untuk tagihan yang sama bisa tiba bersamaan.
 */
class RecordQrisCallback
{
    private const MAX_FIELDS = 40;

    private const MAX_VALUE_LENGTH = 500;

    public function __construct(
        private readonly QrisClient $client,
        private readonly QrisGateway $gateway,
    ) {}

    /**
     * @return array{status: CallbackStatus, signatureValid: bool}
     */
    public function handle(
        string $rawBody,
        ?string $signature,
        ?string $timestamp,
        ?string $event,
        ?string $ipAddress,
    ): array {
        $isValid = $this->client->webhookSignatureMatches($timestamp, $rawBody, $signature);

        /** @var array<string, mixed> $decoded */
        $decoded = $isValid ? (json_decode($rawBody, true) ?: []) : [];

        /** @var array<string, mixed> $data */
        $data = is_array($decoded['data'] ?? null) ? $decoded['data'] : [];

        /*
         * Header X-Event yang dipercaya, bukan `event` di dalam badan.
         * Keduanya ditandatangani bersama — badan oleh tanda tangannya,
         * header timestamp sebagai awalannya — tetapi dokumentasi
         * menyebut header itulah penanda resminya. Badan dipakai hanya
         * bila headernya tidak ada.
         */
        $event ??= is_string($decoded['event'] ?? null) ? $decoded['event'] : null;

        $externalId = $this->string($data, 'external_id');
        $reference = $this->string($data, 'reference');

        $payload = $this->sanitise($decoded);

        $status = DB::transaction(function () use (
            $isValid,
            $event,
            $data,
            $payload,
            $externalId,
            $reference,
            $ipAddress,
            $signature,
        ): CallbackStatus {
            $payment = $isValid ? $this->lockPayment($externalId, $reference) : null;

            $status = $this->resolve($isValid, $event, $payment, $data);

            PaymentCallback::create([
                'payment_id' => $payment?->getKey(),
                'provider' => PaymentProvider::Qris->value,
                'merchant_order_id' => $externalId ?? $reference,
                'signature' => $signature === null ? null : mb_substr($signature, 0, 200),
                'is_signature_valid' => $isValid,
                'payload' => $payload,
                'ip_address' => $ipAddress,
                'status' => $status,
                'processed_at' => $status === CallbackStatus::Processed ? now() : null,
            ]);

            return $status;
        });

        if (! $isValid) {
            Log::warning('Webhook QRIS ditolak: tanda tangan atau stempel waktu tidak sah.', [
                'ip' => $ipAddress,
                'has_secret' => $this->client->hasWebhookSecret(),
            ]);
        }

        return ['status' => $status, 'signatureValid' => $isValid];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolve(
        bool $isValid,
        ?string $event,
        ?Payment $payment,
        array $data,
    ): CallbackStatus {
        if (! $isValid) {
            return CallbackStatus::RejectedInvalid;
        }

        if ($payment === null) {
            /*
             * Tanda tangannya sah, jadi pengirimnya memang gateway kita
             * — tagihannya saja yang tidak dikenali. Dicatat dan
             * dijawab 2xx: pengulangan tidak akan membuatnya dikenal,
             * dan barisnya tetap terlihat staf.
             */
            Log::warning('Webhook QRIS untuk tagihan yang tidak dikenal.', [
                'external_id' => $this->string($data, 'external_id'),
                'reference' => $this->string($data, 'reference'),
            ]);

            return CallbackStatus::Received;
        }

        /*
         * `paid` tidak pernah berubah lagi, kata dokumentasinya. Inilah
         * yang membuat pengiriman ulang — dan pemutaran ulang webhook
         * lama oleh penyerang — tidak berakibat apa-apa.
         */
        if ($payment->status === PaymentStatus::Paid) {
            return CallbackStatus::IgnoredDuplicate;
        }

        if ($event === 'payment.expired') {
            return $this->expire($payment);
        }

        if ($event !== 'payment.paid' || ($data['status'] ?? null) !== 'paid') {
            return CallbackStatus::Received;
        }

        if (! $this->gateway->baseAmountMatches($payment, $data)) {
            return CallbackStatus::AmountMismatch;
        }

        $payment->update([
            'status' => PaymentStatus::Paid,
            'paid_at' => $this->paidAt($data),
            'method' => 'qris',
            'method_label' => 'QRIS',
            'gateway_reference' => $this->string($data, 'reference') ?? $payment->gateway_reference,
            /*
             * QR dibuang begitu lunas. Gateway sendiri berhenti
             * mengirimkan `qris_string` sesudah ini, dan QR yang
             * tersimpan hanya akan memancing transfer kedua yang
             * tercatat sebagai pembayaran telat.
             */
            'qris_payload' => null,
        ]);

        PaymentSucceeded::dispatch($payment);

        return CallbackStatus::Processed;
    }

    /**
     * QR yang kedaluwarsa, bukan tagihannya.
     *
     * Tagihan kita hidup berjam-jam sementara QR gateway hanya 15 menit,
     * jadi menutup tagihan di sini berarti merampas kursi peserta yang
     * baru hendak membayar. Yang dibuang hanyalah QR matinya, supaya
     * pemuatan halaman berikutnya menerbitkan yang baru.
     */
    private function expire(Payment $payment): CallbackStatus
    {
        $raw = $payment->raw_response;

        if (is_array($raw)) {
            $raw['status'] = 'expired';
            $raw['qris_string'] = null;
        }

        $payment->update([
            'qris_payload' => null,
            'raw_response' => $raw,
        ]);

        return CallbackStatus::Received;
    }

    /**
     * Waktu transaksi menurut gateway, atau sekarang bila tidak terbaca.
     *
     * Tipe kembaliannya CarbonInterface, bukan satu kelas tertentu.
     * Aplikasi ini memakai CarbonImmutable lewat `Date::use()`, sehingga
     * now() tidak mengembalikan kelas yang sama dengan Carbon::parse();
     * menyebut salah satunya saja membuat SETIAP webhook pelunasan
     * berakhir dengan TypeError — dan gateway mengulanginya lima kali
     * sebelum menyerah, tanpa tagihan yang pernah lunas.
     *
     * @param  array<string, mixed>  $data
     */
    private function paidAt(array $data): CarbonInterface
    {
        $value = $this->string($data, 'paid_at');

        if ($value === null) {
            return now();
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return now();
        }
    }

    /**
     * Tagihan yang dimaksud webhook, terkunci untuk diperbarui.
     *
     * `external_id` lebih dulu: nomor invoice kita sudah ada sebelum
     * gateway menjawab permintaan penerbitan, sehingga pencocokan ini
     * tetap bekerja walaupun jawaban itu tidak pernah sampai dan
     * `gateway_reference` masih kosong.
     */
    private function lockPayment(?string $externalId, ?string $reference): ?Payment
    {
        $payment = $externalId === null
            ? null
            : Payment::where('invoice_number', $externalId)
                ->where('provider', PaymentProvider::Qris)
                ->lockForUpdate()
                ->first();

        if ($payment !== null) {
            return $payment;
        }

        return $reference === null
            ? null
            : Payment::where('gateway_reference', $reference)
                ->where('provider', PaymentProvider::Qris)
                ->lockForUpdate()
                ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function string(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Badan webhook yang aman disimpan.
     *
     * Pengirim yang tidak jujur dapat melampirkan kolom sebanyak apa
     * pun; membatasi jumlah dan panjangnya menjaga kolom JSON tidak
     * dipakai menggelembungkan basis data. Bersarang satu tingkat,
     * karena objek payment-nya ada di bawah `data`.
     *
     * @param  array<string, mixed>  $decoded
     * @return array<string, mixed>
     */
    private function sanitise(array $decoded): array
    {
        $clean = [];

        foreach ($decoded as $key => $value) {
            if (count($clean) >= self::MAX_FIELDS) {
                break;
            }

            $key = mb_substr((string) $key, 0, 60);

            if (is_array($value)) {
                $clean[$key] = $this->sanitiseFlat($value);

                continue;
            }

            if (! is_scalar($value) && $value !== null) {
                continue;
            }

            $clean[$key] = is_string($value) ? mb_substr($value, 0, self::MAX_VALUE_LENGTH) : $value;
        }

        return $clean;
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<string, mixed>
     */
    private function sanitiseFlat(array $values): array
    {
        $clean = [];

        foreach ($values as $key => $value) {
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
