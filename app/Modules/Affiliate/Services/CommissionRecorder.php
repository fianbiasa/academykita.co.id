<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Services;

use App\Modules\Affiliate\Enums\CommissionStatus;
use App\Modules\Affiliate\Models\AffiliateCommission;
use App\Modules\Affiliate\Models\AffiliateReferral;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Event\Models\EventRegistration;
use App\Modules\Learning\Models\Course;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Melahirkan baris komisi dari sebuah transaksi yang dirujuk.
 *
 * Komisi lahir dalam status Pending dengan tanggal matang di masa depan,
 * bukan langsung menjadi saldo. Pendaftaran yang sudah lunas pun masih
 * dapat dibatalkan atau dananya dikembalikan; tanpa masa tahan, KITA
 * yang menanggung selisihnya.
 *
 * Dasar perhitungannya adalah uang yang BENAR-BENAR dibayar peserta
 * (`payments.total_amount`), bukan `training_schemes.base_price`. Harga
 * daftar dan harga yang disepakati sering berbeda, dan membayar komisi
 * atas harga daftar berarti membayar komisi atas uang yang tidak pernah
 * masuk.
 */
class CommissionRecorder
{
    public function __construct(private readonly CommissionRateResolver $rates) {}

    /**
     * Pendaftaran pelatihan: komisinya lahir saat berkas diverifikasi,
     * bukan saat lunas. Pendaftaran yang berkasnya ditolak tidak pernah
     * menjadi peserta, sehingga tidak pernah menjadi komisi.
     */
    public function forEnrollment(Enrollment $enrollment): ?AffiliateCommission
    {
        return $this->record(
            $enrollment,
            $this->paidAmountFor($enrollment),
            $this->schemeOf($enrollment),
        );
    }

    /**
     * Acara berbayar dan — kelak — pembelian kelas online. Keduanya tidak
     * punya langkah verifikasi berkas, sehingga pelunasan adalah momen
     * paling awal yang dapat dipercaya.
     */
    public function forPayment(Payment $payment): ?AffiliateCommission
    {
        $payable = $payment->payable;

        if (! $payable instanceof Model || $payable instanceof Enrollment) {
            return null;
        }

        /*
         * Item yang dikomisikan: acara bagi tiket, dan kelasnya sendiri
         * bagi pembelian kelas online — di sanalah tarif per item dicari.
         */
        $commissionable = match (true) {
            $payable instanceof EventRegistration => $payable->event,
            $payable instanceof Course => $payable,
            default => null,
        };

        return $this->record($payable, (string) $payment->total_amount, $commissionable);
    }

    private function record(Model $referrable, ?string $baseAmount, ?Model $commissionable): ?AffiliateCommission
    {
        if ($baseAmount === null || (float) $baseAmount <= 0.0) {
            return null;
        }

        $referral = AffiliateReferral::query()
            ->where('referrable_type', $referrable->getMorphClass())
            ->where('referrable_id', $referrable->getKey())
            ->with('affiliate')
            ->first();

        if ($referral?->affiliate === null) {
            return null;
        }

        /*
         * Afiliat yang ditangguhkan tidak menumbuhkan komisi baru.
         * Rujukan yang terlanjur tercatat sebelum penangguhan tetap ada
         * — yang berhenti adalah uangnya, bukan jejaknya.
         */
        if (! $referral->affiliate->status->acceptsReferrals()) {
            return null;
        }

        $rate = $this->rates->resolve($referral->affiliate, $commissionable);
        $hold = max(0, (int) (setting('affiliate.hold_days') ?? 14));

        /*
         * firstOrCreate pada kolom yang indeksnya unik. Webhook Duitku
         * dapat tiba dua kali untuk tagihan yang sama, dan pendengar
         * event ikut terpanggil dua kali — tanpa ini, satu pendaftaran
         * melahirkan dua komisi.
         */
        $commission = AffiliateCommission::firstOrCreate(
            ['affiliate_referral_id' => $referral->id],
            [
                'affiliate_id' => $referral->affiliate_id,
                'commissionable_type' => $commissionable?->getMorphClass(),
                'commissionable_id' => $commissionable?->getKey(),
                'base_amount' => $baseAmount,
                'rate' => $rate,
                'amount' => $this->calculate($baseAmount, $rate),
                'status' => CommissionStatus::Pending,
                'matures_at' => now()->addDays($hold),
            ],
        );

        if ($commission->wasRecentlyCreated) {
            Log::warning('Komisi afiliasi tercatat.', [
                'afiliat' => $referral->affiliate->code,
                'rujukan' => $referral->id,
                'dasar' => $baseAmount,
                'tarif' => $rate,
                'nominal' => $commission->amount,
            ]);
        }

        return $commission;
    }

    /**
     * Dibulatkan ke rupiah penuh. Transfer bank di Indonesia tidak
     * mengenal sen, dan menyimpan pecahan hanya menciptakan selisih
     * antara saldo yang ditampilkan dan uang yang benar-benar dikirim.
     */
    private function calculate(string $baseAmount, string $rate): string
    {
        return number_format(round((float) $baseAmount * (float) $rate / 100), 2, '.', '');
    }

    private function paidAmountFor(Enrollment $enrollment): ?string
    {
        $amount = Payment::query()
            ->where('payable_type', $enrollment->getMorphClass())
            ->where('payable_id', $enrollment->getKey())
            ->where('status', PaymentStatus::Paid->value)
            ->sum('total_amount');

        return (float) $amount <= 0.0 ? null : (string) $amount;
    }

    private function schemeOf(Enrollment $enrollment): ?TrainingScheme
    {
        $id = $enrollment->trainingSchemeId();

        return $id === null ? null : TrainingScheme::find($id);
    }
}
