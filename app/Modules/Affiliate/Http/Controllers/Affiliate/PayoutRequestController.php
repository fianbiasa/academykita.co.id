<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Http\Controllers\Affiliate;

use App\Modules\Affiliate\Exceptions\PayoutNotAllowed;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Services\PayoutRequester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PayoutRequestController
{
    public function __construct(private readonly PayoutRequester $requester) {}

    public function store(Request $request): RedirectResponse
    {
        /** @var Affiliate $affiliate */
        $affiliate = $request->attributes->get('affiliate');

        try {
            $payout = $this->requester->request($affiliate);
        } catch (PayoutNotAllowed $e) {
            /*
             * Alasannya ditulis untuk dibaca afiliat dan dikembalikan apa
             * adanya. Pesan generik "terjadi kesalahan" hanya menghasilkan
             * telepon ke staf.
             */
            return back()->withErrors(['payout' => $e->getMessage()]);
        }

        return back()->with(
            'success',
            'Pengajuan pencairan '.$payout->reference.' terkirim. Staf KITA akan memprosesnya.',
        );
    }
}
