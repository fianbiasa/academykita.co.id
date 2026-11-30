<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Actions\Reports\RevenueReport;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Shared\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Laporan manajemen.
 *
 * Angka di sini dipakai mengambil keputusan dan dilaporkan ke pemilik,
 * jadi yang dijaga bukan hanya halamannya terbuka, melainkan angkanya
 * benar.
 */
class LaporanManajemenTest extends TestCase
{
    use RefreshDatabase;

    private function lunas(string $tanggal, int $nominal): Payment
    {
        return Payment::factory()->create([
            'status' => PaymentStatus::Paid,
            'paid_at' => CarbonImmutable::parse($tanggal),
            'total_amount' => $nominal,
        ]);
    }

    // --- Angka pendapatan ----------------------------------------------------

    #[Test]
    public function pendapatan_hanya_menghitung_tagihan_yang_lunas(): void
    {
        $this->lunas('2026-11-10 09:00:00', 5_000_000);

        Payment::factory()->create([
            'status' => PaymentStatus::Pending,
            'total_amount' => 9_000_000,
        ]);
        Payment::factory()->create([
            'status' => PaymentStatus::Refunded,
            'paid_at' => CarbonImmutable::parse('2026-11-11 09:00:00'),
            'total_amount' => 7_000_000,
        ]);

        $total = app(RevenueReport::class)->total(
            CarbonImmutable::parse('2026-11-01'),
            CarbonImmutable::parse('2026-11-30'),
        );

        $this->assertSame(5_000_000, $total);
    }

    #[Test]
    public function pendapatan_dikelompokkan_ke_bulan_yang_benar(): void
    {
        $this->lunas('2026-10-05 10:00:00', 1_000_000);
        $this->lunas('2026-11-05 10:00:00', 2_000_000);
        $this->lunas('2026-11-20 10:00:00', 3_000_000);

        $bulanan = app(RevenueReport::class)->monthly(
            CarbonImmutable::parse('2026-10-01'),
            CarbonImmutable::parse('2026-12-31'),
        );

        $this->assertCount(3, $bulanan);
        $this->assertSame(['2026-10', '2026-11', '2026-12'], array_column($bulanan, 'bulan'));
        $this->assertSame([1_000_000, 5_000_000, 0], array_column($bulanan, 'total'));
    }

    /**
     * Bulan tanpa transaksi tetap muncul sebagai nol. Grafik yang
     * melompati bulan kosong menyembunyikan justru bulan yang perlu
     * ditanyakan.
     */
    #[Test]
    public function bulan_tanpa_transaksi_tetap_tampil(): void
    {
        $bulanan = app(RevenueReport::class)->monthly(
            CarbonImmutable::parse('2026-01-01'),
            CarbonImmutable::parse('2026-12-31'),
        );

        $this->assertCount(12, $bulanan);
        $this->assertSame(0, array_sum(array_column($bulanan, 'total')));
    }

    /**
     * Rentangnya inklusif di kedua ujung: pembayaran pukul 23.00 pada
     * tanggal terakhir tetap masuk laporan bulan itu.
     */
    #[Test]
    public function rentang_mencakup_seluruh_hari_terakhirnya(): void
    {
        $this->lunas('2026-11-30 23:00:00', 4_000_000);

        $total = app(RevenueReport::class)->total(
            CarbonImmutable::parse('2026-11-01'),
            CarbonImmutable::parse('2026-11-30'),
        );

        $this->assertSame(4_000_000, $total);
    }

    // --- Halaman -------------------------------------------------------------

    #[Test]
    public function owner_dapat_membuka_seluruh_laporan(): void
    {
        $owner = User::factory()->owner()->create();

        foreach ([
            'admin.reports.summary',
            'admin.reports.finance',
            'admin.reports.receivables',
            'admin.reports.operations',
        ] as $route) {
            $this->actingAs($owner)->get(route($route))->assertOk();
        }
    }

    /**
     * Laporannya memuat pendapatan, piutang, dan beban kerja tiap mentor
     * — bukan bahan yang dibagikan ke seluruh staf.
     */
    #[Test]
    public function staf_tidak_dapat_membuka_laporan(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.reports.summary'))
            ->assertForbidden();
    }

    #[Test]
    public function perubahan_bulanan_tidak_dihitung_ketika_bulan_lalu_nol(): void
    {
        $this->travelTo('2026-11-15 10:00:00');
        $this->lunas('2026-11-10 09:00:00', 5_000_000);

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.reports.summary'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('revenue.thisMonth', 5_000_000)
                ->where('revenue.lastMonth', 0)
                ->where('revenue.changePercent', null));
    }

    // --- Ekspor --------------------------------------------------------------

    #[Test]
    public function ekspor_keuangan_memuat_tagihan_pada_rentangnya(): void
    {
        $dalam = $this->lunas('2026-11-10 09:00:00', 5_000_000);
        $luar = $this->lunas('2026-09-10 09:00:00', 1_000_000);

        $response = $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.reports.export', [
                'laporan' => 'keuangan',
                'dari' => '2026-11-01',
                'sampai' => '2026-11-30',
            ]))
            ->assertOk();

        $csv = $response->streamedContent();

        $this->assertStringContainsString($dalam->invoice_number, $csv);
        $this->assertStringNotContainsString($luar->invoice_number, $csv);
    }

    #[Test]
    public function nama_laporan_yang_tidak_dikenal_ditolak(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/admin/laporan/rahasia/ekspor')
            ->assertNotFound();
    }
}
