<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Services\Qris;

use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Contracts\PaymentInstruction;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Exceptions\QrisRequestFailed;
use App\Modules\Billing\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pembayaran QRIS lewat QRIS Gateway.
 *
 * Peserta memindai satu QR dengan e-wallet atau m-banking apa pun, dan
 * tagihannya lunas begitu gateway mencocokkan uang masuk di GoPay
 * Merchant.
 *
 * Perbedaan penting dengan Duitku: QR gateway ini hanya berumur 15 menit,
 * sedangkan tagihan kita sendiri hidup berjam-jam. Satu tagihan karena
 * itu dapat menerbitkan beberapa QR berturut-turut — peserta yang kembali
 * keesokan harinya mendapat QR baru, bukan QR mati atau halaman galat.
 */
class QrisGateway implements PaymentGateway
{
    /**
     * Sisa waktu minimum sebuah QR agar masih layak ditampilkan.
     *
     * QR yang tinggal setengah menit bukan kemudahan melainkan jebakan:
     * peserta sempat memindainya, lalu uangnya masuk sesudah batas waktu
     * dan tercatat sebagai pembayaran telat yang harus direfund.
     */
    private const RENEW_MARGIN_SECONDS = 90;

    public function __construct(private readonly QrisClient $client) {}

    /**
     * Menyiapkan QR untuk sebuah tagihan.
     *
     * Dipanggil pada setiap pemuatan halaman tagihan, sehingga yang
     * pertama diperiksa adalah apakah QR sebelumnya masih hidup. Tanpa
     * penjagaan itu setiap penyegaran halaman menerbitkan tagihan baru di
     * gateway — dan setiap tagihan menahan satu kode unik pada nominal
     * yang sama sampai dua jam ke depan.
     */
    public function createPayment(Payment $payment): PaymentInstruction
    {
        if ($payment->status->isSettled()) {
            return $this->closedInstruction('Tagihan ini sudah lunas.');
        }

        /*
         * Tagihan yang sudah lewat tenggat TIDAK menerbitkan QR baru.
         * Menerbitkannya berarti menagih uang untuk kursi yang sudah
         * dilepas — dan QRIS gateway ini tidak dapat dibatalkan setelah
         * terbit.
         */
        if ($payment->isExpired() || $payment->status !== PaymentStatus::Pending) {
            return $this->closedInstruction(
                'Tagihan ini sudah melewati batas waktu pembayaran. Silakan buat pendaftaran baru.',
            );
        }

        $invoice = $this->liveInvoice($payment) ?? $this->issue($payment);

        return $this->instruction($invoice);
    }

    /**
     * Keadaan tagihan menurut gateway.
     *
     * Hanya ditanyakan bila tagihannya memang pernah diterbitkan di sana.
     * Statusnya dikembalikan apa adanya; yang memutuskan boleh-tidaknya
     * sebuah tagihan dinaikkan menjadi lunas adalah pemanggilnya.
     *
     * @throws QrisRequestFailed
     */
    public function checkStatus(Payment $payment): PaymentStatus
    {
        $reference = $payment->gateway_reference;

        if ($reference === null || $reference === '') {
            return $payment->status;
        }

        $data = $this->client->payment($reference);

        /*
         * Nominal tetap diperiksa. Jawaban ini menentukan pelunasan
         * tanpa melewati tanda tangan webhook, jadi tagihan yang
         * nominal dasarnya tidak cocok — misalnya reference yang
         * tertukar — tidak boleh melunasi apa pun.
         */
        if (($data['status'] ?? null) === 'paid' && ! $this->baseAmountMatches($payment, $data)) {
            Log::warning('Nominal tagihan QRIS tidak cocok saat rekonsiliasi.', [
                'payment' => $payment->invoice_number,
                'reference' => $reference,
                'base_amount' => $data['base_amount'] ?? null,
            ]);

            return PaymentStatus::Pending;
        }

        return match ($data['status'] ?? null) {
            'paid' => PaymentStatus::Paid,
            'pending' => PaymentStatus::Pending,
            'expired' => PaymentStatus::Expired,
            default => $payment->status,
        };
    }

    /**
     * Apakah nominal dasar yang dilaporkan gateway sama dengan tagihan.
     *
     * `base_amount` yang dibandingkan, bukan `amount`: yang terakhir
     * sudah ditambahi kode unik Rp 1–999 milik gateway dan karena itu
     * memang TIDAK PERNAH sama dengan nilai tagihan kita.
     *
     * @param  array<string, mixed>  $data
     */
    public function baseAmountMatches(Payment $payment, array $data): bool
    {
        $base = $data['base_amount'] ?? null;

        // Jawaban lama atau sebagian bisa saja tidak membawanya.
        // Nominal penuh dikurangi kode uniknya memberi angka yang sama.
        if (! is_numeric($base)) {
            $amount = $data['amount'] ?? null;
            $unique = $data['unique_code'] ?? null;

            if (! is_numeric($amount) || ! is_numeric($unique)) {
                return false;
            }

            $base = (float) $amount - (float) $unique;
        }

        return $payment->amountMatches((float) $base);
    }

    /**
     * Callback QRIS tidak pernah lewat jalur ini.
     *
     * Tanda tangannya dihitung dari BADAN MENTAH beserta stempel waktu di
     * header, bukan dari pasangan kolom di dalam payload seperti Duitku,
     * sehingga array hasil decode tidak cukup untuk memverifikasinya.
     * Jalurnya ada di RecordQrisCallback. Mengembalikan false di sini
     * memastikan tidak ada pintu kedua yang melunasi tagihan.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyCallback(array $payload, ?string $signature): bool
    {
        return false;
    }

    /**
     * Menerbitkan tagihan baru di gateway dan menyimpan hasilnya.
     *
     * @return array<string, mixed>
     *
     * @throws QrisRequestFailed
     */
    private function issue(Payment $payment): array
    {
        $amount = (int) round((float) $payment->total_amount);

        if ($amount < QrisClient::MIN_AMOUNT || $amount > QrisClient::MAX_AMOUNT) {
            throw new QrisRequestFailed(sprintf(
                'Nominal tagihan Rp %s di luar jangkauan QRIS (Rp %s – Rp %s).',
                number_format($amount, 0, ',', '.'),
                number_format(QrisClient::MIN_AMOUNT, 0, ',', '.'),
                number_format(QrisClient::MAX_AMOUNT, 0, ',', '.'),
            ));
        }

        $data = $this->client->createPayment(
            $this->payloadFor($payment, $amount),
            $this->idempotencyKey($payment),
        );

        $payment->forceFill([
            'gateway_reference' => is_string($data['reference'] ?? null) ? $data['reference'] : null,
            'payment_url' => is_string($data['checkout_url'] ?? null) ? $data['checkout_url'] : null,
            'qris_payload' => is_string($data['qris_string'] ?? null) ? $data['qris_string'] : null,
            'raw_response' => $data,
        ])->save();

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadFor(Payment $payment, int $amount): array
    {
        $payload = [
            'amount' => $amount,
            /*
             * Nomor invoice kita sendiri, bukan id baris. Inilah satu-
             * satunya penanda yang sudah ada SEBELUM gateway menjawab,
             * sehingga webhook tetap dapat dicocokkan walaupun jawaban
             * permintaan ini tidak pernah sampai kembali kepada kita.
             */
            'external_id' => $payment->invoice_number,
            'return_url' => route('peserta.payments.show', $payment),
        ];

        $callbackUrl = route('webhook.qris');

        /*
         * Gateway hanya menerima callback_url https yang mengarah ke
         * alamat internet publik, dan menolak seluruh permintaan dengan
         * 422 bila syarat itu tidak terpenuhi. Di lingkungan lokal
         * alamatnya http://…​.test, jadi kolomnya ditinggalkan kosong:
         * lebih baik pelunasannya menunggu rekonsiliasi terjadwal
         * daripada tagihannya tidak dapat diterbitkan sama sekali.
         */
        if (str_starts_with($callbackUrl, 'https://')) {
            $payload['callback_url'] = $callbackUrl;
        } else {
            Log::warning('URL callback QRIS bukan https, webhook tidak didaftarkan.', [
                'url' => $callbackUrl,
            ]);
        }

        return $payload;
    }

    /**
     * Kunci idempotensi untuk penerbitan berikutnya.
     *
     * Disimpan sebelum permintaan dikirim, dan DIPAKAI ULANG selama
     * percobaan sebelumnya belum menghasilkan tagihan. Itulah gunanya:
     * permintaan yang terputus di tengah jalan diulang dengan kunci yang
     * sama, dan gateway mengembalikan tagihan yang terlanjur dibuatnya
     * alih-alih membuat yang kedua.
     *
     * Kunci diputar begitu tagihan sebelumnya benar-benar ada tetapi
     * sudah mati. Memakai kunci lama di sana dijawab 200 berisi tagihan
     * kedaluwarsa itu juga — peserta akan memandangi QR yang sudah tidak
     * bisa dibayar.
     */
    private function idempotencyKey(Payment $payment): string
    {
        $key = $payment->gateway_idempotency_key;

        if ($key !== null && $key !== '' && $payment->gateway_reference === null) {
            return $key;
        }

        $key = $payment->invoice_number.'-'.Str::lower(Str::random(10));

        $payment->forceFill([
            'gateway_idempotency_key' => $key,
            'gateway_reference' => null,
            'payment_url' => null,
            'qris_payload' => null,
        ])->save();

        return $key;
    }

    /**
     * Tagihan gateway yang masih hidup dan masih milik tagihan ini.
     *
     * @return array<string, mixed>|null
     */
    private function liveInvoice(Payment $payment): ?array
    {
        $raw = $payment->raw_response;

        if (! is_array($raw)) {
            return null;
        }

        /*
         * Reference-nya harus yang sedang tersimpan. `raw_response`
         * dipakai bersama seluruh penyedia, jadi sisa jawaban Duitku
         * dari sebelum peserta berpindah cara bayar tidak boleh
         * terbaca sebagai QR yang masih berlaku.
         */
        $reference = $raw['reference'] ?? null;

        if (! is_string($reference) || $reference !== $payment->gateway_reference) {
            return null;
        }

        if (($raw['status'] ?? null) !== 'pending') {
            return null;
        }

        if (! is_string($raw['qris_string'] ?? null)) {
            return null;
        }

        $expiresAt = $this->parseTime($raw['expires_at'] ?? null);

        if ($expiresAt === null || $expiresAt->subSeconds(self::RENEW_MARGIN_SECONDS)->isPast()) {
            return null;
        }

        return $raw;
    }

    /**
     * Immutable, bukan Carbon biasa: `subSeconds()` di bawah mengubah
     * objeknya sendiri pada Carbon yang mutable, sehingga pembacaan
     * berikutnya atas waktu yang sama diam-diam sudah bergeser.
     */
    private function parseTime(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function instruction(array $data): PaymentInstruction
    {
        $amount = is_numeric($data['amount'] ?? null) ? (int) $data['amount'] : 0;
        $expiresAt = $this->parseTime($data['expires_at'] ?? null);
        $qrisString = is_string($data['qris_string'] ?? null) ? $data['qris_string'] : null;

        $details = ['Nominal' => 'Rp '.number_format($amount, 0, ',', '.')];

        if (is_string($data['reference'] ?? null)) {
            $details['Kode Bayar'] = $data['reference'];
        }

        if ($expiresAt !== null) {
            $details['Berlaku Sampai'] = $expiresAt->timezone(config('app.timezone'))->format('H:i');
        }

        return new PaymentInstruction(
            kind: 'qris',
            details: $details,
            redirectUrl: is_string($data['checkout_url'] ?? null) ? $data['checkout_url'] : null,
            qrisPayload: $qrisString,
            note: 'Pindai QR di atas dengan aplikasi e-wallet atau m-banking apa pun, '
                .'lalu bayar TEPAT sejumlah nominal di atas — tiga angka terakhirnya '
                .'adalah kode unik yang membuat pembayaran Anda langsung dikenali.
'
                .'QR ini hanya berlaku 15 menit. Setelah lewat, muat ulang halaman ini '
                .'untuk mendapatkan QR baru; jangan membayar QR lama karena uangnya '
                .'tidak akan melunasi tagihan ini.',
        );
    }

    private function closedInstruction(string $note): PaymentInstruction
    {
        return new PaymentInstruction(kind: 'qris_closed', note: $note);
    }
}
