<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Listeners;

use App\Modules\Billing\Contracts\PaymentFollowUp;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Support\NomorWhatsApp;

/**
 * Mengabari pembayar lewat WhatsApp begitu tagihannya lunas.
 *
 * Email konfirmasinya memang terkirim, tetapi email transaksional dari
 * lembaga pelatihan kerap mendarat di tab Promosi atau terbaca berjam-jam
 * kemudian. Peserta yang baru saja menekan "bayar" ingin tahu sekarang
 * bahwa uangnya sampai — dan nomor WhatsApp-nya sudah terbukti saat
 * mendaftar, jadi pesan ini mendarat di tangan orangnya.
 *
 * Dipasang pada event, bukan di dalam pemverifikasi pembayaran, agar
 * kedua cara bayar ikut tercakup: gateway maupun pelunasan manual oleh
 * staf. Yang lewat gateway justru paling membutuhkannya — tidak ada bukti
 * transfer yang menunggu persetujuan, sehingga tidak ada apa pun yang
 * menandai keberhasilannya selain halaman yang sudah terlanjur ditutup.
 */
class NotifyPayerByWhatsApp
{
    public function handle(PaymentSucceeded $event): void
    {
        $payment = $event->payment;
        $nomor = NomorWhatsApp::baku($payment->payer?->phone);

        if ($nomor === null) {
            return;
        }

        $nominal = 'Rp '.number_format((float) $payment->total_amount, 0, ',', '.');

        /*
         * Kalimat lanjutannya ditanyakan kepada barang yang dibeli.
         *
         * Sebelumnya bunyinya ditulis keras di sini dengan nada
         * pendaftaran, sehingga pembeli kelas online disuruh melengkapi
         * berkas persyaratan yang tidak pernah diminta darinya lalu
         * ditautkan ke halaman pendaftaran yang kosong baginya.
         */
        $payable = $payment->payable;
        $lanjutan = $payable instanceof PaymentFollowUp
            ? $payable->paidFollowUp()
            : [
                'instruction' => 'Rinciannya dapat Anda lihat di halaman tagihan.',
                'url' => route('peserta.payments.show', $payment),
            ];

        /*
         * Paragraf penutup opsional, ditempatkan sesudah tautannya.
         * Untuk pendaftaran batch, di sinilah undangan grup WhatsApp
         * angkatannya dititipkan.
         */
        $tambahan = $lanjutan['extra'] ?? null;

        SendWhatsApp::dispatch(
            to: $nomor,
            text: "Pembayaran Anda sudah kami terima. ✅\n\n"
                ."Invoice: *{$payment->invoice_number}*\n"
                ."Nominal: *{$nominal}*\n\n"
                .$lanjutan['instruction']."\n\n"
                .$lanjutan['url']
                .($tambahan === null ? '' : "\n\n".$tambahan),
            purpose: 'payment.paid',
            /*
             * Kunci idempotensinya terikat pada tagihannya, bukan pada
             * waktu. Satu tagihan hanya boleh menghasilkan satu kabar
             * lunas, betapa pun seringnya event-nya terpicu ulang —
             * percobaan ulang antrean, atau callback gateway yang datang
             * dua kali.
             */
            idempotencyKey: 'payment-paid-'.$payment->getKey(),
            relatedType: $payment->getMorphClass(),
            relatedId: $payment->getKey(),
        );
    }
}
