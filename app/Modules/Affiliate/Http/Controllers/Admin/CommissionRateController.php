<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Http\Controllers\Admin;

use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateCommissionRate;
use App\Modules\Catalog\Models\TrainingScheme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

/**
 * Tarif komisi per skema, baik yang berlaku umum maupun yang khusus
 * seorang afiliat.
 *
 * Keduanya menempati tabel yang sama dan dibedakan oleh `affiliate_id`
 * yang boleh kosong. Ditulis selalu lewat updateOrCreate: indeks unik
 * pada kolom bernilai NULL tidak ditegakkan basis data mana pun —
 * MariaDB maupun SQLite menganggap dua NULL sebagai dua nilai berbeda —
 * sehingga satu-satunya yang mencegah tarif umum ganda adalah jalur
 * tulis ini.
 */
class CommissionRateController
{
    public function index(): Response
    {
        Gate::authorize('setRate', Affiliate::class);

        $schemes = TrainingScheme::query()->orderBy('name')->get(['id', 'code', 'name']);

        $rates = AffiliateCommissionRate::query()
            ->whereNull('affiliate_id')
            ->where('commissionable_type', (new TrainingScheme)->getMorphClass())
            ->pluck('rate', 'commissionable_id');

        return inertia('admin/affiliates/rates', [
            'defaultRate' => setting('affiliate.commission_rate'),
            'schemes' => $schemes
                ->map(fn (TrainingScheme $scheme): array => [
                    'id' => $scheme->id,
                    'code' => $scheme->code,
                    'name' => $scheme->name,
                    'rate' => $rates[$scheme->id] ?? null,
                ])
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('setRate', Affiliate::class);

        $data = $request->validate([
            'affiliate_id' => ['nullable', 'integer', 'exists:affiliates,id'],
            'scheme_id' => ['required', 'integer', 'exists:training_schemes,id'],
            // Kosong berarti "ikut lapis di bawahnya", bukan nol persen.
            'rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [], [
            'scheme_id' => 'skema pelatihan',
            'rate' => 'tarif',
        ]);

        $kunci = [
            'affiliate_id' => $data['affiliate_id'] ?? null,
            'commissionable_type' => (new TrainingScheme)->getMorphClass(),
            'commissionable_id' => $data['scheme_id'],
        ];

        if ($data['rate'] === null) {
            AffiliateCommissionRate::query()
                ->where('affiliate_id', $kunci['affiliate_id'])
                ->where('commissionable_type', $kunci['commissionable_type'])
                ->where('commissionable_id', $kunci['commissionable_id'])
                ->delete();

            return back()->with('success', 'Tarif khusus dihapus; skema ini kembali mengikuti tarif bawaan.');
        }

        AffiliateCommissionRate::updateOrCreate($kunci, ['rate' => $data['rate']]);

        return back()->with('success', 'Tarif komisi disimpan.');
    }

    public function destroy(AffiliateCommissionRate $rate): RedirectResponse
    {
        Gate::authorize('setRate', Affiliate::class);

        $rate->delete();

        return back()->with('success', 'Tarif khusus dihapus.');
    }
}
