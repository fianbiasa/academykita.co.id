<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Public;

use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Penyaring halaman jadwal.
 *
 * Penyaring bulan pernah memakai `strftime`, fungsi yang hanya ada di
 * SQLite: halamannya 200 di mesin pengembang dan 500 di produksi yang
 * memakai MariaDB. Tes ini menjaga perilakunya; PortableSqlGuardTest
 * menjaga agar fungsi semacam itu tidak masuk lagi.
 */
class BatchFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function batchStartingOn(string $date): Batch
    {
        return Batch::factory()->create([
            'status' => BatchStatus::Open,
            'company_id' => null,
            'start_date' => $date,
            'end_date' => $date,
            'registration_closes_at' => null,
        ]);
    }

    #[Test]
    public function penyaring_bulan_hanya_menampilkan_batch_bulan_itu(): void
    {
        $this->travelTo('2026-01-05');

        $januari = $this->batchStartingOn('2026-01-20');
        $februari = $this->batchStartingOn('2026-02-10');

        $this->get('/jadwal?bulan=2026-01')
            ->assertOk()
            ->assertSee($januari->code)
            ->assertDontSee($februari->code);
    }

    #[Test]
    public function batch_pada_hari_terakhir_bulan_ikut_tersaring(): void
    {
        $this->travelTo('2026-01-05');

        $akhirBulan = $this->batchStartingOn('2026-01-31');

        $this->get('/jadwal?bulan=2026-01')
            ->assertOk()
            ->assertSee($akhirBulan->code);
    }

    #[Test]
    public function bulan_dengan_format_salah_ditolak_validasi(): void
    {
        $this->get('/jadwal?bulan=januari')->assertSessionHasErrors('bulan');
    }

    #[Test]
    public function tanpa_penyaring_seluruh_batch_mendatang_tampil(): void
    {
        $this->travelTo('2026-01-05');

        $this->batchStartingOn('2026-01-20');
        $this->batchStartingOn('2026-02-10');

        $this->get('/jadwal')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->has('batches.data', 2));
    }
}
