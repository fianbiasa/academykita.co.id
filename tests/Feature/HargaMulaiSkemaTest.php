<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Corporate\Models\Company;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Support\HargaMulaiSkema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Harga yang tampil di katalog berasal dari batch, bukan dari
 * `training_schemes.base_price`.
 *
 * Keduanya tidak pernah terhubung: base_price adalah angka acuan yang
 * diketik sekali, sementara yang ditagih selalu `batches.price`.
 * Memasang base_price di kartu katalog berarti menjanjikan angka yang
 * tidak ada batch-nya.
 */
class HargaMulaiSkemaTest extends TestCase
{
    use RefreshDatabase;

    private function skema(): TrainingScheme
    {
        return TrainingScheme::factory()->create([
            'is_published' => true,
            'base_price' => 9_000_000,
        ]);
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function batch(TrainingScheme $skema, array $atribut = []): Batch
    {
        return Batch::factory()->create([
            'training_scheme_id' => $skema->id,
            'company_id' => null,
            'status' => BatchStatus::Open,
            'start_date' => now()->addMonth()->toDateString(),
            'end_date' => now()->addMonth()->addDays(3)->toDateString(),
            'registration_closes_at' => null,
            'early_bird_price' => null,
            'early_bird_until' => null,
            ...$atribut,
        ]);
    }

    private function hitung(TrainingScheme $skema): ?int
    {
        return app(HargaMulaiSkema::class)->untuk([(int) $skema->id])[(int) $skema->id] ?? null;
    }

    #[Test]
    public function harga_terendah_di_antara_batch_terjadwal_yang_dipakai(): void
    {
        $skema = $this->skema();
        $this->batch($skema, ['price' => 3_000_000]);
        $this->batch($skema, ['price' => 2_250_000]);

        $this->assertSame(2_250_000, $this->hitung($skema));
    }

    /**
     * Yang dijanjikan "mulai Rp X" harus angka yang benar-benar dibayar
     * peserta yang mendaftar hari ini.
     */
    #[Test]
    public function harga_early_bird_yang_masih_berlaku_ikut_diperhitungkan(): void
    {
        $skema = $this->skema();
        $this->batch($skema, [
            'price' => 3_000_000,
            'early_bird_price' => 2_500_000,
            'early_bird_until' => now()->addWeek()->toDateString(),
        ]);

        $this->assertSame(2_500_000, $this->hitung($skema));
    }

    #[Test]
    public function harga_early_bird_yang_sudah_lewat_diabaikan(): void
    {
        $skema = $this->skema();
        $this->batch($skema, [
            'price' => 3_000_000,
            'early_bird_price' => 2_500_000,
            'early_bird_until' => now()->subDay()->toDateString(),
        ]);

        $this->assertSame(3_000_000, $this->hitung($skema));
    }

    /**
     * Tanpa batch terjadwal tidak ada angka yang jujur untuk
     * ditampilkan — meskipun base_price skemanya terisi.
     */
    #[Test]
    public function skema_tanpa_batch_terjadwal_tidak_punya_harga_mulai(): void
    {
        $skema = $this->skema();

        $this->assertNull($this->hitung($skema));
    }

    #[Test]
    public function batch_yang_belum_dibuka_tidak_dihitung(): void
    {
        $skema = $this->skema();
        $this->batch($skema, ['price' => 1_000_000, 'status' => BatchStatus::Draft]);

        $this->assertNull($this->hitung($skema));
    }

    #[Test]
    public function batch_yang_sudah_lewat_tidak_dihitung(): void
    {
        $skema = $this->skema();
        $this->batch($skema, [
            'price' => 1_000_000,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->subMonth()->addDays(3)->toDateString(),
        ]);

        $this->assertNull($this->hitung($skema));
    }

    #[Test]
    public function batch_yang_pendaftarannya_sudah_ditutup_tidak_dihitung(): void
    {
        $skema = $this->skema();
        $this->batch($skema, [
            'price' => 1_000_000,
            'registration_closes_at' => now()->subDay()->toDateString(),
        ]);

        $this->assertNull($this->hitung($skema));
    }

    /**
     * Batch privat milik satu perusahaan tidak pernah menjadi harga
     * etalase: harganya hasil negosiasi in-house, biasanya jauh di bawah
     * harga publik.
     */
    #[Test]
    public function batch_privat_milik_perusahaan_tidak_dihitung(): void
    {
        $skema = $this->skema();
        $this->batch($skema, [
            'price' => 500_000,
            'company_id' => Company::factory()->create()->id,
        ]);
        $this->batch($skema, ['price' => 3_000_000]);

        $this->assertSame(3_000_000, $this->hitung($skema));
    }

    #[Test]
    public function halaman_skema_menampilkan_hubungi_kami_tanpa_batch_terjadwal(): void
    {
        $skema = $this->skema();

        $this->get(route('schemes.show', $skema))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('scheme.startingPrice', null));
    }

    #[Test]
    public function halaman_skema_menampilkan_harga_batch_terjadwal(): void
    {
        $skema = $this->skema();
        $this->batch($skema, ['price' => 2_750_000]);

        $this->get(route('schemes.show', $skema))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('scheme.startingPrice', 2_750_000));
    }
}
