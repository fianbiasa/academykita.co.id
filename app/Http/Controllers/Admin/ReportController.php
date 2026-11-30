<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Admin;

use App\Actions\Reports\OperationalReport;
use App\Actions\Reports\RevenueReport;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan manajemen. Khusus Owner.
 *
 * Memadukan Billing, Enrollment, Scheduling, dan Certification, sehingga
 * tinggal di composition root — tidak satu pun modul boleh mengimpor
 * yang lain demi menyusun angkanya.
 */
class ReportController
{
    public function __construct(
        private readonly RevenueReport $revenue,
        private readonly OperationalReport $operational,
    ) {}

    /**
     * Dasbor eksekutif: angka besar yang ditanyakan pemilik.
     */
    public function summary(): Response
    {
        $sekarang = CarbonImmutable::now();
        $bulanIni = $sekarang->startOfMonth();
        $bulanLalu = $bulanIni->subMonth();

        $pendapatanBulanIni = $this->revenue->total($bulanIni, $sekarang);
        $pendapatanBulanLalu = $this->revenue->total($bulanLalu, $bulanLalu->endOfMonth());

        return inertia('admin/reports/summary', [
            'revenue' => [
                'thisMonth' => $pendapatanBulanIni,
                'lastMonth' => $pendapatanBulanLalu,
                /*
                 * Persentase perubahan tidak dihitung ketika bulan lalu
                 * nol: pembaginya nol, dan "naik tak terhingga persen"
                 * bukan informasi. Klien menampilkan "—" untuk null.
                 */
                'changePercent' => $pendapatanBulanLalu === 0
                    ? null
                    : (int) round(($pendapatanBulanIni - $pendapatanBulanLalu) / $pendapatanBulanLalu * 100),
                'monthly' => $this->revenue->monthly($sekarang->subMonths(11)->startOfMonth(), $sekarang),
            ],
            'conversion' => $this->conversion(),
            'occupancy' => $this->occupancy(),
        ]);
    }

    /**
     * Berapa banyak pendaftaran yang benar-benar sampai terverifikasi.
     *
     * @return array<string, int|null>
     */
    private function conversion(): array
    {
        $masuk = Enrollment::query()
            ->whereNotIn('status', [EnrollmentStatus::Draft->value])
            ->count();

        $terverifikasi = Enrollment::query()
            ->whereIn('status', [
                EnrollmentStatus::Verified->value,
                EnrollmentStatus::Active->value,
                EnrollmentStatus::Completed->value,
            ])
            ->count();

        $batal = Enrollment::query()
            ->whereIn('status', [
                EnrollmentStatus::Cancelled->value,
                EnrollmentStatus::Refunded->value,
            ])
            ->count();

        return [
            'total' => $masuk,
            'verified' => $terverifikasi,
            'cancelled' => $batal,
            'percent' => $masuk === 0 ? null : (int) round($terverifikasi / $masuk * 100),
        ];
    }

    /**
     * Keterisian batch yang sedang berjalan maupun akan datang.
     *
     * @return array<string, int|null>
     */
    private function occupancy(): array
    {
        $rows = $this->operational->perBatch(limit: 20);
        $terisi = array_sum(array_column($rows, 'participants'));

        return [
            'batches' => count($rows),
            'participants' => $terisi,
            'averagePerBatch' => $rows === [] ? null : (int) round($terisi / count($rows)),
        ];
    }

    /**
     * Laporan keuangan per periode.
     */
    public function finance(Request $request): Response
    {
        [$from, $to] = $this->range($request);

        $payments = $this->revenue->paidBetween($from, $to);

        return inertia('admin/reports/finance', [
            'filters' => ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()],
            'total' => (int) round((float) $payments->sum('total_amount')),
            'count' => $payments->count(),
            'byProvider' => $payments
                ->groupBy(fn (Payment $p): string => $p->provider->label())
                ->map(fn ($group, $label): array => [
                    'label' => $label,
                    'total' => (int) round((float) $group->sum('total_amount')),
                    'count' => $group->count(),
                ])
                ->values()
                ->all(),
            'payments' => $payments
                ->map(fn (Payment $p): array => [
                    'invoiceNumber' => $p->invoice_number,
                    'payerName' => $p->payer?->name,
                    'providerLabel' => $p->provider->label(),
                    'totalAmount' => $p->total_amount,
                    'paidAt' => $p->paid_at?->translatedFormat('d M Y · H:i'),
                ])
                ->all(),
            'monthly' => $this->revenue->monthly($from, $to),
        ]);
    }

    /**
     * Piutang dan riwayat refund.
     */
    public function receivables(): Response
    {
        $sekarang = CarbonImmutable::now();

        $outstanding = Payment::query()
            ->whereIn('status', [
                PaymentStatus::Pending->value,
                PaymentStatus::AwaitingVerification->value,
            ])
            ->with('payer:id,name,email')
            ->orderBy('created_at')
            ->get();

        return inertia('admin/reports/receivables', [
            'outstanding' => [
                'total' => (int) round((float) $outstanding->sum('total_amount')),
                'count' => $outstanding->count(),
                'rows' => $outstanding
                    ->map(fn (Payment $p): array => [
                        'invoiceNumber' => $p->invoice_number,
                        'payerName' => $p->payer?->name,
                        'statusLabel' => $p->status->label(),
                        'totalAmount' => $p->total_amount,
                        'createdAt' => $p->created_at?->translatedFormat('d M Y'),
                        /*
                         * Umur piutang dibulatkan ke hari penuh. Angka ini
                         * dipakai staf untuk memutuskan siapa yang ditelepon
                         * lebih dulu, bukan untuk perhitungan bunga.
                         */
                        'ageDays' => $p->created_at === null
                            ? null
                            : (int) $p->created_at->startOfDay()->diffInDays($sekarang->startOfDay()),
                    ])
                    ->all(),
            ],
            'refunds' => Payment::query()
                ->where('status', PaymentStatus::Refunded->value)
                ->with('payer:id,name')
                ->orderByDesc('refunded_at')
                ->limit(100)
                ->get()
                ->map(fn (Payment $p): array => [
                    'invoiceNumber' => $p->invoice_number,
                    'payerName' => $p->payer?->name,
                    'totalAmount' => $p->total_amount,
                    'refundedAt' => $p->refunded_at?->translatedFormat('d M Y'),
                ])
                ->all(),
        ]);
    }

    /**
     * Laporan operasional: kelulusan, kehadiran, beban mengajar.
     */
    public function operations(): Response
    {
        return inertia('admin/reports/operations', [
            'batches' => $this->operational->perBatch(),
            'mentors' => $this->operational->mentorWorkload(),
        ]);
    }

    /**
     * Ekspor CSV untuk laporan mana pun.
     */
    public function export(Request $request, string $laporan): StreamedResponse
    {
        [$from, $to] = $this->range($request);

        [$filename, $header, $rows] = match ($laporan) {
            'keuangan' => [
                "keuangan-{$from->toDateString()}-{$to->toDateString()}.csv",
                ['Nomor Invoice', 'Pembayar', 'Metode', 'Nominal', 'Tanggal Lunas'],
                $this->revenue->paidBetween($from, $to)->map(fn (Payment $p): array => [
                    $p->invoice_number,
                    $p->payer?->name,
                    $p->provider->label(),
                    $p->total_amount,
                    $p->paid_at?->format('Y-m-d H:i'),
                ])->all(),
            ],
            'operasional' => [
                'operasional-'.$from->toDateString().'.csv',
                ['Kode Batch', 'Skema', 'Mulai', 'Status', 'Peserta', 'Kehadiran (%)', 'Sertifikat', 'Kelulusan (%)'],
                array_map(fn (array $row): array => [
                    $row['code'],
                    $row['schemeName'],
                    $row['startDate'],
                    $row['statusLabel'],
                    $row['participants'],
                    $row['attendancePercent'],
                    $row['certificates'],
                    $row['graduationPercent'],
                ], $this->operational->perBatch()),
            ],
            'mentor' => [
                'beban-mentor-'.$from->toDateString().'.csv',
                ['Nama', 'Email', 'Jumlah Batch', 'Jumlah Sesi'],
                array_map(fn (array $row): array => [
                    $row['name'],
                    $row['email'],
                    $row['batches'],
                    $row['sessions'],
                ], $this->operational->mentorWorkload()),
            ],
            default => abort(404),
        };

        return response()->streamDownload(function () use ($header, $rows): void {
            $out = fopen('php://output', 'wb');

            if ($out === false) {
                throw new RuntimeException('Tidak dapat membuka aliran keluaran untuk ekspor CSV.');
            }

            // BOM agar Excel di Windows membaca karakter non-ASCII dengan benar.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);

            foreach ($rows as $row) {
                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Rentang tanggal laporan. Bawaannya bulan berjalan.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function range(Request $request): array
    {
        $filters = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [], ['dari' => 'tanggal mulai', 'sampai' => 'tanggal akhir']);

        $to = isset($filters['sampai'])
            ? CarbonImmutable::parse($filters['sampai'])
            : CarbonImmutable::now();

        $from = isset($filters['dari'])
            ? CarbonImmutable::parse($filters['dari'])
            : $to->startOfMonth();

        return [$from, $to];
    }
}
