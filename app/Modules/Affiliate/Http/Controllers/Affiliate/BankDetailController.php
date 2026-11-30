<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Http\Controllers\Affiliate;

use App\Modules\Affiliate\Models\Affiliate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

/**
 * Rekening dan NPWP afiliat.
 *
 * Diisi afiliat sendiri, bukan staf. Staf yang mengetikkan nomor rekening
 * orang lain adalah jalan tercepat menuju transfer ke rekening yang
 * salah — dan tidak ada yang bisa membantahnya setelah uangnya pindah.
 */
class BankDetailController
{
    public function edit(Request $request): Response
    {
        /** @var Affiliate $affiliate */
        $affiliate = $request->attributes->get('affiliate');

        return inertia('affiliate/bank', [
            'bank' => [
                'bank_name' => $affiliate->bank_name,
                'bank_account_number' => $affiliate->bank_account_number,
                'bank_account_holder' => $affiliate->bank_account_holder,
                'npwp' => $affiliate->npwp,
            ],
            'taxRate' => setting('affiliate.tax_rate'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Affiliate $affiliate */
        $affiliate = $request->attributes->get('affiliate');

        Gate::authorize('updateBankDetails', $affiliate);

        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:60'],
            'bank_account_number' => ['required', 'string', 'max:40', 'regex:/^[0-9]+$/'],
            'bank_account_holder' => ['required', 'string', 'max:120'],
            'npwp' => ['nullable', 'string', 'max:30'],
        ], [
            'bank_account_number.regex' => 'Nomor rekening hanya boleh berisi angka.',
        ], [
            'bank_name' => 'nama bank',
            'bank_account_number' => 'nomor rekening',
            'bank_account_holder' => 'nama pemilik rekening',
            'npwp' => 'NPWP',
        ]);

        $affiliate->update($data);

        return back()->with('success', 'Data rekening disimpan.');
    }
}
