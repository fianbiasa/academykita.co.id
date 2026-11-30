<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Services;

use App\Modules\Affiliate\Enums\CommissionStatus;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateClick;
use App\Modules\Affiliate\Models\AffiliateCommission;
use App\Modules\Affiliate\Models\AffiliateReferral;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Angka-angka yang dilihat afiliat dan staf.
 *
 * Seluruh kueri di sini memakai sintaks yang sama di SQLite maupun
 * MariaDB: pengelompokan per hari memakai RENTANG tanggal yang dirakit
 * di PHP, bukan fungsi tanggal basis data. `strftime` dan `DATE_FORMAT`
 * masing-masing hanya ada di salah satunya — dan PortableSqlGuardTest
 * memang melarang keduanya.
 */
class AffiliateStatistics
{
    /**
     * @return array<string, mixed>
     */
    public function for(Affiliate $affiliate, int $days = 30): array
    {
        $since = now()->subDays($days - 1)->startOfDay();

        return [
            'periodDays' => $days,
            'summary' => $this->summary($affiliate, $since),
            'daily' => $this->daily($affiliate, $since, $days),
            'sources' => $this->sources($affiliate, $since),
            'landingPages' => $this->landingPages($affiliate, $since),
            'devices' => $this->devices($affiliate, $since),
            'earnings' => $this->earnings($affiliate),
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function summary(Affiliate $affiliate, CarbonInterface $since): array
    {
        $clicks = AffiliateClick::query()->where('affiliate_id', $affiliate->id);

        $totalClicks = (clone $clicks)->where('created_at', '>=', $since)->count();

        $uniqueVisitors = (clone $clicks)
            ->where('created_at', '>=', $since)
            ->distinct()
            ->count('visitor_hash');

        $conversions = AffiliateReferral::query()
            ->where('affiliate_id', $affiliate->id)
            ->where('attributed_at', '>=', $since)
            ->count();

        return [
            'clicks' => $totalClicks,
            'uniqueVisitors' => $uniqueVisitors,
            'conversions' => $conversions,
            /*
             * Dihitung terhadap pengunjung unik, bukan total klik. Satu
             * orang yang membuka tautan lima kali lalu mendaftar sekali
             * adalah konversi 100%, bukan 20% — dan afiliat yang membaca
             * 20% akan mengira tautannya buruk.
             */
            'conversionRate' => $uniqueVisitors === 0
                ? '0.0'
                : number_format($conversions / $uniqueVisitors * 100, 1, '.', ''),
            'clicksAllTime' => $clicks->count(),
            'conversionsAllTime' => AffiliateReferral::query()->where('affiliate_id', $affiliate->id)->count(),
        ];
    }

    /**
     * Deret harian untuk grafik. Hari tanpa klik tetap muncul sebagai nol
     * — grafik yang melompati hari kosong membuat garisnya berbohong.
     *
     * @return list<array{date: string, label: string, clicks: int, conversions: int}>
     */
    private function daily(Affiliate $affiliate, CarbonInterface $since, int $days): array
    {
        $clicks = AffiliateClick::query()
            ->where('affiliate_id', $affiliate->id)
            ->where('created_at', '>=', $since)
            ->get(['created_at'])
            ->countBy(fn (AffiliateClick $click): string => $click->created_at->toDateString());

        $conversions = AffiliateReferral::query()
            ->where('affiliate_id', $affiliate->id)
            ->where('attributed_at', '>=', $since)
            ->get(['attributed_at'])
            ->countBy(fn (AffiliateReferral $referral): string => $referral->attributed_at->toDateString());

        $deret = collect(range(0, $days - 1))
            ->map(function (int $offset) use ($since, $clicks, $conversions): array {
                $date = $since->copy()->addDays($offset);
                $key = $date->toDateString();

                return [
                    'date' => $key,
                    'label' => $date->translatedFormat('j M'),
                    'clicks' => (int) ($clicks[$key] ?? 0),
                    'conversions' => (int) ($conversions[$key] ?? 0),
                ];
            })
            ->all();

        return array_values($deret);
    }

    /**
     * @return list<array{name: string, clicks: int, visitors: int}>
     */
    private function sources(Affiliate $affiliate, CarbonInterface $since): array
    {
        return $this->breakdown($affiliate, $since, 'source');
    }

    /**
     * @return list<array{name: string, clicks: int, visitors: int}>
     */
    private function devices(Affiliate $affiliate, CarbonInterface $since): array
    {
        return $this->breakdown($affiliate, $since, 'device');
    }

    /**
     * @return list<array{name: string, clicks: int, visitors: int}>
     */
    private function landingPages(Affiliate $affiliate, CarbonInterface $since): array
    {
        return $this->breakdown($affiliate, $since, 'landing_path');
    }

    /**
     * Baris rekap dibaca lewat query builder dasar, bukan lewat model.
     * Hasilnya memang bukan AffiliateClick: tidak ada id, tidak ada
     * kolom aslinya, hanya tiga alias hitungan.
     *
     * @param  'source'|'device'|'landing_path'  $column
     * @return list<array{name: string, clicks: int, visitors: int}>
     */
    private function breakdown(Affiliate $affiliate, CarbonInterface $since, string $column): array
    {
        /*
         * Ekspresinya ditulis utuh untuk setiap kolom, bukan dirangkai
         * dari variabel. selectRaw tidak menerima parameter terikat bagi
         * nama kolom, sehingga satu-satunya jaminan yang tersisa adalah
         * bahwa SQL-nya harfiah — dan bentuk match inilah yang
         * memaksanya tetap begitu.
         */
        $ekspresi = match ($column) {
            'source' => 'source as nama, count(*) as klik, count(distinct visitor_hash) as pengunjung',
            'device' => 'device as nama, count(*) as klik, count(distinct visitor_hash) as pengunjung',
            'landing_path' => 'landing_path as nama, count(*) as klik, count(distinct visitor_hash) as pengunjung',
        };

        $baris = AffiliateClick::query()
            ->where('affiliate_id', $affiliate->id)
            ->where('created_at', '>=', $since)
            ->toBase()
            ->selectRaw($ekspresi)
            ->groupBy($column)
            ->orderByDesc('klik')
            ->limit(10)
            ->get()
            ->map(fn (object $row): array => [
                'name' => in_array($row->nama, [null, ''], true) ? 'beranda' : (string) $row->nama,
                'clicks' => (int) $row->klik,
                'visitors' => (int) $row->pengunjung,
            ])
            ->all();

        return array_values($baris);
    }

    /**
     * Komisi per status, seluruh masa. Berbeda dari angka klik yang
     * dibatasi periode: uang tidak kedaluwarsa karena pergantian bulan.
     *
     * @return array<string, string>
     */
    private function earnings(Affiliate $affiliate): array
    {
        /** @var Collection<string, object> $sums */
        $sums = AffiliateCommission::query()
            ->where('affiliate_id', $affiliate->id)
            ->selectRaw('status, sum(amount) as total')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $total = fn (CommissionStatus $status): string => (string) ($sums[$status->value]->total ?? 0);

        return [
            'pending' => $total(CommissionStatus::Pending),
            'matured' => $total(CommissionStatus::Matured),
            'paid' => $total(CommissionStatus::Paid),
            'cancelled' => $total(CommissionStatus::Cancelled),
        ];
    }
}
