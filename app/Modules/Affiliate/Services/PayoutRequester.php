<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Services;

use App\Modules\Affiliate\Enums\PayoutStatus;
use App\Modules\Affiliate\Exceptions\PayoutNotAllowed;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliatePayout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mengubah komisi matang menjadi satu pengajuan pencairan.
 *
 * Seluruhnya di dalam satu transaksi basis data, dan komisinya dikunci
 * lebih dahulu. Tanpa penguncian, dua klik beruntun pada tombol "Ajukan
 * Pencairan" dapat melahirkan dua pengajuan yang berisi komisi yang sama
 * — dan KITA membayar dua kali.
 */
class PayoutRequester
{
    /**
     * @throws PayoutNotAllowed
     */
    public function request(Affiliate $affiliate): AffiliatePayout
    {
        if (! $affiliate->status->acceptsReferrals()) {
            throw new PayoutNotAllowed('Akun afiliat Anda sedang ditangguhkan. Hubungi staf KITA.');
        }

        if ($affiliate->bank_account_number === null || $affiliate->bank_account_holder === null) {
            throw new PayoutNotAllowed('Lengkapi data rekening terlebih dahulu sebelum mengajukan pencairan.');
        }

        $minimum = (float) (setting('affiliate.minimum_payout') ?? 0);

        return DB::transaction(function () use ($affiliate, $minimum): AffiliatePayout {
            $commissions = $affiliate->commissions()
                ->withdrawable()
                ->lockForUpdate()
                ->get();

            $gross = (float) $commissions->sum('amount');

            if ($gross <= 0.0) {
                throw new PayoutNotAllowed('Belum ada komisi yang siap dicairkan.');
            }

            if ($gross < $minimum) {
                throw new PayoutNotAllowed(sprintf(
                    'Minimum pencairan Rp%s. Saldo siap cair Anda baru Rp%s.',
                    number_format($minimum, 0, ',', '.'),
                    number_format($gross, 0, ',', '.'),
                ));
            }

            /*
             * Potongan PPh. Nol berarti tidak memotong — bawaannya begitu,
             * karena kewajiban memotong bergantung pada status pajak KITA
             * dan afiliatnya. Angkanya disalin ke baris pencairan supaya
             * perubahan tarif di kemudian hari tidak mengubah pencairan
             * yang sudah terjadi.
             */
            $taxRate = max(0.0, min(100.0, (float) (setting('affiliate.tax_rate') ?? 0)));
            $tax = round($gross * $taxRate / 100);

            $payout = AffiliatePayout::create([
                'affiliate_id' => $affiliate->id,
                'reference' => $this->reference(),
                'gross_amount' => $gross,
                'tax_amount' => $tax,
                'net_amount' => $gross - $tax,
                'status' => PayoutStatus::Requested,
                'bank_name' => $affiliate->bank_name,
                'bank_account_number' => $affiliate->bank_account_number,
                'bank_account_holder' => $affiliate->bank_account_holder,
                'requested_at' => now(),
            ]);

            $affiliate->commissions()
                ->whereIn('id', $commissions->pluck('id'))
                ->update(['affiliate_payout_id' => $payout->id, 'updated_at' => now()]);

            return $payout;
        });
    }

    private function reference(): string
    {
        do {
            $reference = 'CAIR-'.now()->format('ym').'-'.Str::upper(Str::random(6));
        } while (AffiliatePayout::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
