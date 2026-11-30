<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Actions\Reports;

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Angka pendapatan untuk laporan dan dasbor eksekutif.
 *
 * Pengelompokan per bulan dikerjakan di PHP, bukan lewat fungsi tanggal
 * basis data. `strftime` hanya ada di SQLite dan `DATE_FORMAT` hanya di
 * MariaDB — kueri yang memakai salah satunya berjalan mulus di mesin
 * pengembang lalu membalas 500 di produksi. Pernah terjadi di halaman
 * jadwal, dan PortableSqlGuardTest dibuat karenanya.
 *
 * Volumenya memang memungkinkan: KITA menerbitkan ratusan tagihan per
 * tahun, bukan jutaan.
 */
class RevenueReport
{
    /**
     * Pendapatan per bulan selama rentang yang diminta.
     *
     * @return list<array{bulan: string, label: string, total: int, transaksi: int}>
     */
    public function monthly(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = $this->paidBetween($from, $to);

        $buckets = [];
        $cursor = $from->startOfMonth();

        // Bulan tanpa transaksi tetap muncul sebagai nol. Grafik yang
        // melompati bulan kosong menyembunyikan justru bulan yang perlu
        // ditanyakan.
        while ($cursor->lessThanOrEqualTo($to)) {
            $buckets[$cursor->format('Y-m')] = [
                'bulan' => $cursor->format('Y-m'),
                'label' => $cursor->translatedFormat('M Y'),
                'total' => 0,
                'transaksi' => 0,
            ];

            $cursor = $cursor->addMonth();
        }

        foreach ($rows as $row) {
            $key = $row->paid_at?->format('Y-m');

            if ($key === null || ! isset($buckets[$key])) {
                continue;
            }

            $buckets[$key]['total'] += (int) round((float) $row->total_amount);
            $buckets[$key]['transaksi']++;
        }

        return array_values($buckets);
    }

    /**
     * Total pendapatan pada satu rentang.
     */
    public function total(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) round((float) Payment::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$from->startOfDay(), $to->endOfDay()])
            ->sum('total_amount'));
    }

    /**
     * Tagihan lunas pada satu rentang, untuk dirinci maupun diekspor.
     *
     * @return Collection<int, Payment>
     */
    public function paidBetween(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Payment::query()
            ->where('status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$from->startOfDay(), $to->endOfDay()])
            ->with('payer:id,name,email')
            ->orderBy('paid_at')
            ->get();
    }
}
