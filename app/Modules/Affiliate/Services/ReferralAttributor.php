<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Services;

use App\Modules\Affiliate\Http\Middleware\CaptureReferral;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateReferral;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Menautkan sebuah transaksi baru kepada afiliat yang merujuknya.
 *
 * Dipanggil pada saat transaksinya LAHIR, bukan saat dibayar. Pembayaran
 * lewat Duitku membawa pengunjung keluar dari situs dan kembali lagi;
 * menunggu sampai lunas berarti bertaruh pada cookie yang mungkin sudah
 * tidak ikut serta.
 */
class ReferralAttributor
{
    public function __construct(private readonly Request $request) {}

    /**
     * @return AffiliateReferral|null Null bila tidak ada rujukan yang sah.
     */
    public function attribute(Model $referrable): ?AffiliateReferral
    {
        $code = $this->request->cookie(CaptureReferral::COOKIE);

        if (! is_string($code) || $code === '') {
            return null;
        }

        $affiliate = Affiliate::query()->active()->where('code', $code)->first();

        if ($affiliate === null) {
            return null;
        }

        /*
         * Rujukan diri sendiri ditolak. Tanpa pagar ini, afiliat cukup
         * membuka tautannya sendiri lalu mendaftar untuk memotong harga
         * pelatihannya sebesar komisi — yang bukan program afiliasi,
         * melainkan diskon tersembunyi tanpa persetujuan siapa pun.
         */
        $buyerId = $referrable->getAttribute('user_id');

        if ($buyerId !== null && (int) $buyerId === (int) $affiliate->user_id) {
            return null;
        }

        /*
         * firstOrCreate, bukan create: satu transaksi hanya boleh punya
         * satu afiliat, dan basis data pun menegakkannya lewat indeks
         * unik. Pemanggilan ulang tidak boleh melempar galat ke tengah
         * alur pendaftaran peserta.
         */
        return AffiliateReferral::firstOrCreate(
            [
                'referrable_type' => $referrable->getMorphClass(),
                'referrable_id' => $referrable->getKey(),
            ],
            [
                'affiliate_id' => $affiliate->id,
                'landing_path' => mb_substr($this->request->path(), 0, 255),
                'attributed_at' => now(),
            ],
        );
    }
}
