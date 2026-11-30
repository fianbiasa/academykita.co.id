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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Menggugurkan komisi ketika transaksinya batal atau dananya kembali.
 *
 * Hanya komisi yang MASIH dalam masa tahan yang digugurkan otomatis.
 * Setelah matang, uangnya sudah dinyatakan menjadi hak afiliat — bahkan
 * mungkin sudah ditransfer — dan menariknya kembali adalah keputusan
 * manusia yang harus tercatat sebagai penyesuaian, bukan konsekuensi
 * diam-diam dari perubahan status di modul lain.
 *
 * Itulah alasan masa tahannya ada: memberi jendela ketika pembatalan
 * masih murah.
 */
class CommissionCanceller
{
    public function cancelFor(Model $referrable, string $reason): int
    {
        $commissions = AffiliateCommission::query()
            ->where('status', CommissionStatus::Pending->value)
            ->whereHas(
                'referral',
                fn ($q) => $q
                    ->where('referrable_type', $referrable->getMorphClass())
                    ->where('referrable_id', $referrable->getKey()),
            )
            ->get();

        foreach ($commissions as $commission) {
            $commission->update([
                'status' => CommissionStatus::Cancelled,
                'cancelled_reason' => mb_substr($reason, 0, 160),
            ]);

            Log::warning('Komisi afiliasi digugurkan.', [
                'komisi' => $commission->id,
                'nominal' => $commission->amount,
                'alasan' => $reason,
            ]);
        }

        return $commissions->count();
    }
}
