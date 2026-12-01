<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Contracts\PaymentInstruction;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Platform\Contracts\SettingStore;

/**
 * Transfer manual ke rekening resmi KITA.
 *
 * Tidak ada callback: status berubah hanya setelah staf memverifikasi bukti
 * transfer yang diunggah peserta.
 */
class ManualTransferGateway implements PaymentGateway
{
    /**
     * Rentang kode unik. Dimulai dari 101, bukan 1: nominal berakhiran
     * 001 terbaca seperti pembulatan, bukan penanda.
     */
    private const KODE_MIN = 101;

    private const KODE_MAKS = 999;

    public function __construct(private readonly SettingStore $settings) {}

    public function createPayment(Payment $payment): PaymentInstruction
    {
        $kode = $this->kodeUnik($payment);
        $nominal = (float) $payment->total_amount + $kode;

        return new PaymentInstruction(
            kind: 'bank_transfer',
            details: [
                'Bank' => (string) $this->settings->get('payment.bank_name'),
                'Nomor Rekening' => (string) $this->settings->get('payment.bank_account_number'),
                'Atas Nama' => (string) $this->settings->get('payment.bank_account_name'),
                'Nominal' => 'Rp '.number_format($nominal, 0, ',', '.'),
                'Kode Invoice' => $payment->invoice_number,
            ],
            note: "Transfer TEPAT sejumlah di atas — tiga angka terakhir ({$kode}) "
                .'adalah kode unik tagihan ini, yang membuat pembayaran Anda '
                .'langsung dikenali.
'
                .'Setelah transfer, unggah buktinya. Tim KITA memverifikasi '
                .'dalam 1x24 jam kerja.',
        );
    }

    /**
     * Tiga digit di ekor nominal, tetap selama tagihannya hidup.
     *
     * Dua peserta yang mendaftar pelatihan yang sama mentransfer nominal
     * yang persis sama, dan mutasi rekening tidak menyebutkan nomor
     * invoice. Tanpa kode ini staf hanya dapat mencocokkannya setelah
     * bukti transfer diunggah — padahal sebagian peserta tidak pernah
     * mengunggahnya, dan uangnya menggantung tanpa pemilik.
     *
     * Diterbitkan sekali lalu disimpan: kode yang berubah setiap halaman
     * dibuka membuat peserta mentransfer angka yang sudah tidak berlaku.
     */
    private function kodeUnik(Payment $payment): int
    {
        if ($payment->unique_code !== null) {
            return $payment->unique_code;
        }

        /*
         * Dihindari bentrok dengan tagihan lain yang masih menunggu
         * pembayaran dengan nominal dasar yang sama — justru pasangan
         * itulah yang kodenya dimaksudkan membedakan.
         */
        $terpakai = Payment::query()
            ->where('id', '!=', $payment->getKey())
            ->where('total_amount', $payment->total_amount)
            ->where('status', PaymentStatus::Pending)
            ->whereNotNull('unique_code')
            ->pluck('unique_code')
            ->all();

        $tersedia = array_values(array_diff(range(self::KODE_MIN, self::KODE_MAKS), $terpakai));

        // Habis berarti ratusan tagihan menunggu pada nominal yang sama.
        // Lebih baik mengulang kode daripada menolak menerbitkan tagihan.
        $kode = $tersedia === []
            ? random_int(self::KODE_MIN, self::KODE_MAKS)
            : $tersedia[array_rand($tersedia)];

        $payment->forceFill(['unique_code' => $kode])->save();

        return $kode;
    }

    /**
     * Status transfer manual tidak dapat ditanyakan ke pihak mana pun —
     * kebenarannya ada di basis data kita sendiri.
     */
    public function checkStatus(Payment $payment): PaymentStatus
    {
        return $payment->status;
    }

    /**
     * Transfer manual tidak menerima callback. Selalu ditolak agar tidak ada
     * jalur yang bisa melunasi tagihan tanpa verifikasi staf.
     */
    public function verifyCallback(array $payload, ?string $signature): bool
    {
        return false;
    }
}
