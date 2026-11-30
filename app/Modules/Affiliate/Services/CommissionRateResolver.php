<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Services;

use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateCommissionRate;
use Illuminate\Database\Eloquent\Model;

/**
 * Menentukan tarif komisi yang berlaku untuk satu afiliat atas satu item.
 *
 * Empat lapis, yang paling khusus menang:
 *
 *   1. tarif afiliat ini untuk item ini   (AK3U untuk Budi → 18%)
 *   2. tarif khusus afiliat ini           (Budi → 15% untuk apa pun)
 *   3. tarif item ini untuk semua afiliat (AK3U → 12%)
 *   4. tarif global                       (pengaturan affiliate.commission_rate)
 *
 * Lapis 1 dan 3 tinggal di tabel yang sama, dibedakan oleh kolom
 * `affiliate_id` yang boleh kosong. Lapis 2 ada di kolom pada baris
 * afiliatnya sendiri.
 *
 * Hasilnya SELALU disalin ke baris komisi yang lahir dari sini. Tarif
 * boleh berubah besok; komisi yang sudah lahir tidak boleh ikut berubah.
 */
class CommissionRateResolver
{
    public function resolve(Affiliate $affiliate, ?Model $commissionable): string
    {
        if ($commissionable !== null) {
            $khusus = $this->lookup($commissionable, $affiliate->id);

            if ($khusus !== null) {
                return $khusus;
            }
        }

        if ($affiliate->commission_rate !== null) {
            return (string) $affiliate->commission_rate;
        }

        if ($commissionable !== null) {
            $perItem = $this->lookup($commissionable, null);

            if ($perItem !== null) {
                return $perItem;
            }
        }

        return $this->global();
    }

    /**
     * Tarif global, dibaca dari pengaturan.
     *
     * Dijepit 0–100 karena nilainya diketik manusia di halaman pengaturan.
     * Angka negatif akan melahirkan komisi negatif yang memakan saldo
     * afiliat lain saat dijumlahkan, dan angka di atas 100 membuat KITA
     * membayar lebih besar daripada harga pelatihannya.
     */
    public function global(): string
    {
        $rate = (float) (setting('affiliate.commission_rate') ?? 0);

        return number_format(max(0.0, min(100.0, $rate)), 2, '.', '');
    }

    private function lookup(Model $commissionable, ?int $affiliateId): ?string
    {
        $rate = AffiliateCommissionRate::query()
            ->where('commissionable_type', $commissionable->getMorphClass())
            ->where('commissionable_id', $commissionable->getKey())
            ->when(
                $affiliateId === null,
                fn ($q) => $q->whereNull('affiliate_id'),
                fn ($q) => $q->where('affiliate_id', $affiliateId),
            )
            ->value('rate');

        return $rate === null ? null : (string) $rate;
    }
}
