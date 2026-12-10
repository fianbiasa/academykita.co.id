<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Contracts\PaymentCreator;
use App\Modules\Billing\Contracts\PaymentInstruction;
use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Exceptions\GatewayRequestFailed;
use App\Modules\Billing\Jobs\IssueExternalInvoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\PaymentGatewayManager;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreatePayment implements PaymentCreator
{
    public function __construct(private readonly PaymentGatewayManager $gateways) {}

    /**
     * Membuat tagihan untuk sebuah objek yang dapat dibayar.
     *
     * Bila sudah ada tagihan terbuka untuk objek yang sama, tagihan itulah
     * yang dikembalikan. Tanpa ini, peserta yang menyegarkan halaman akan
     * menumpuk banyak invoice untuk satu pendaftaran.
     *
     * @return array{payment: Payment, instruction: PaymentInstruction}
     */
    public function handle(
        Model $payable,
        User $payer,
        float $amount,
        PaymentProvider $provider = PaymentProvider::Manual,
        ?int $expiresInHours = 48,
    ): array {
        $isNew = false;

        $payment = DB::transaction(function () use ($payable, $payer, $amount, $provider, $expiresInHours, &$isNew): Payment {
            /*
             * Pembayarnya ikut menyaring, bukan hanya objek yang dibayar.
             *
             * Pendaftaran dan tiket acara masing-masing milik satu orang,
             * sehingga di sana penyaring ini tidak mengubah apa pun. Kelas
             * online berbeda: SATU kelas dibeli banyak orang, dan tanpa
             * baris ini pembeli kedua akan dialihkan ke tagihan milik
             * pembeli pertama — lalu membuka kelas atas nama orang lain
             * ketika membayarnya.
             */
            $existing = Payment::where('payable_type', $payable->getMorphClass())
                ->where('payable_id', $payable->getKey())
                ->where('user_id', $payer->getKey())
                ->open()
                ->lockForUpdate()
                ->first();

            if ($existing !== null && ! $existing->isExpired()) {
                return $existing;
            }

            $existing?->update(['status' => PaymentStatus::Expired]);

            $isNew = true;

            return Payment::create([
                'invoice_number' => $this->nextInvoiceNumber(),
                'payable_type' => $payable->getMorphClass(),
                'payable_id' => $payable->getKey(),
                'user_id' => $payer->getKey(),
                'provider' => $provider,
                'amount' => $amount,
                'fee_amount' => 0,
                'total_amount' => $amount,
                'status' => PaymentStatus::Pending,
                'expires_at' => $expiresInHours === null ? null : now()->addHours($expiresInHours),
            ]);
        });

        // Hanya tagihan yang benar-benar baru. Peserta yang menyegarkan
        // halaman mendapat tagihan yang sama, dan invoice-nya tidak boleh
        // diterbitkan dua kali.
        if ($isNew) {
            IssueExternalInvoice::dispatch($payment->id);
        }

        return [
            'payment' => $payment,
            'instruction' => $this->instructionFor($payment),
        ];
    }

    /**
     * Cara membayar tagihan yang baru dibuat.
     *
     * Penyedia yang sedang bermasalah TIDAK ikut menggagalkan
     * pendaftaran. Tagihannya sudah tersimpan pada titik ini, jadi
     * melempar galat ke atas berarti pendaftar menerima layar galat
     * sementara kursinya sudah terpakai dan invoicenya sudah terbit —
     * padahal halaman tagihan sanggup menerangkan keadaannya dan
     * menawarkan transfer manual.
     *
     * Berlaku hanya untuk gangguan sesaat, misalnya 503 dari QRIS ketika
     * seluruh kode unik untuk nominal itu sedang terpakai. Penyedia yang
     * kredensialnya belum diisi melempar InvalidArgumentException dan
     * tetap dibiarkan naik: itu salah konfigurasi, bukan gangguan, dan
     * sudah disaring lebih dulu oleh PaymentGatewayManager::available().
     */
    private function instructionFor(Payment $payment): PaymentInstruction
    {
        try {
            return $this->gateways->for($payment->provider)->createPayment($payment);
        } catch (GatewayRequestFailed $exception) {
            report($exception);

            return new PaymentInstruction(
                kind: 'unavailable',
                note: 'Pembayaran online sedang tidak dapat dihubungi. '
                    .'Coba muat ulang halaman ini beberapa saat lagi, '
                    .'atau pilih transfer manual.',
            );
        }
    }

    private function nextInvoiceNumber(): string
    {
        $prefix = 'INV-'.now()->year.'-';

        $last = Payment::where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $sequence = $last === null ? 1 : ((int) substr($last, strlen($prefix))) + 1;

        return $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }
}
