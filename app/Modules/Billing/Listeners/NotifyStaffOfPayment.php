<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Listeners;

use App\Modules\Billing\Contracts\Invoiceable;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Models\Payment;
use App\Modules\Platform\Contracts\OperationalMail;
use App\Modules\Platform\Contracts\SettingStore;

/**
 * Memberi tahu tim KITA setiap ada tagihan yang lunas.
 *
 * Sebelum pendengar ini ada, uang masuk tanpa sepengetahuan siapa pun di
 * KITA. Peserta menerima e-tiket atau konfirmasinya sendiri, tetapi tidak
 * ada satu pun pesan yang menuju staf — satu-satunya cara mengetahuinya
 * adalah membuka halaman pembayaran dan memeriksanya sendiri.
 *
 * Berlaku untuk kedua cara bayar, bukan hanya transfer manual. Pembayaran
 * lewat gateway justru yang paling mudah terlewat: tidak ada bukti
 * transfer yang menunggu persetujuan, sehingga tidak ada apa pun yang
 * menumpuk di layar staf sebagai pengingat.
 *
 * Dikirim ke alamat resmi lembaga, bukan ke tiap staf — mengikuti
 * NotifyStaffOfInquiry. Daftar penerimanya dikelola di sisi email, bukan
 * di aplikasi, sehingga pergantian staf tidak menuntut perubahan kode.
 */
class NotifyStaffOfPayment
{
    public function __construct(
        private readonly OperationalMail $mail,
        private readonly SettingStore $settings,
    ) {}

    public function handle(PaymentSucceeded $event): void
    {
        $recipient = $this->settings->get('contact.email');

        if (! is_string($recipient) || $recipient === '') {
            return;
        }

        $payment = $event->payment;

        $this->mail->queue(
            to: $recipient,
            subject: "Pembayaran lunas: {$payment->invoice_number}",
            heading: 'Satu tagihan baru saja lunas',
            view: 'emails.staff-payment',
            data: [
                'details' => [
                    'Nomor invoice' => $payment->invoice_number,
                    'Untuk' => $this->itemSummary($payment),
                    'Pembayar' => $payment->payer?->name,
                    'Email' => $payment->payer?->email,
                    'Nominal' => 'Rp '.number_format((float) $payment->total_amount, 0, ',', '.'),
                    'Cara pembayaran' => $payment->provider->label(),
                    'Waktu lunas' => $payment->paid_at?->translatedFormat('j F Y, H:i'),
                ],
            ],
            actionUrl: route('admin.payments.index'),
            actionLabel: 'Buka Pembayaran',
            /*
             * Satu tagihan hanya boleh mengabari staf sekali. Callback
             * Duitku dikirim ulang bila balasan pertama tidak sampai, dan
             * tanpa kunci ini setiap pengiriman ulang melahirkan satu
             * email lagi untuk uang yang sama.
             */
            idempotencyKey: "staff-payment-{$payment->id}",
            purpose: 'payment.staff',
            related: $payment,
            metadata: ['invoice_number' => $payment->invoice_number],
        );
    }

    /**
     * Apa yang dibeli, dibaca dari invoice objeknya sendiri.
     *
     * Billing tidak boleh mengimpor Enrollment maupun Event hanya untuk
     * menyusun satu baris email, jadi keterangannya diminta lewat kontrak
     * Invoiceable yang memang sudah dipakai penerbitan invoice.
     */
    private function itemSummary(Payment $payment): ?string
    {
        $payable = $payment->payable;

        if (! $payable instanceof Invoiceable) {
            return null;
        }

        $names = array_map(
            fn (array $line): string => $line['name'],
            $payable->invoiceLineItems(),
        );

        return $names === [] ? null : implode(', ', $names);
    }
}
