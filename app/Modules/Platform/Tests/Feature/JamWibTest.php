<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Tests\Feature;

use App\Concerns\CountsBatchSeats;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Batas waktu yang ditulis sebagai TANGGAL berlaku sampai akhir hari itu.
 *
 * Kolomnya bertipe datetime, tetapi formulirnya memakai input tanggal
 * sehingga nilainya selalu tersimpan pukul 00:00. Diperlakukan harfiah,
 * setiap batas waktu berakhir sehari lebih awal daripada yang tertulis —
 * tanpa galat apa pun, hanya tombol yang mati dan sertifikat yang
 * dinyatakan mati sebelum waktunya.
 */
class JamWibTest extends TestCase
{
    use CountsBatchSeats, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    #[Test]
    public function aplikasi_berjalan_pada_waktu_indonesia_barat(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('+07:00', now()->format('P'));
    }

    #[Test]
    public function pendaftaran_batch_masih_terbuka_sepanjang_hari_penutupannya(): void
    {
        $batch = Batch::factory()->create([
            'registration_closes_at' => today(),
            'start_date' => today()->addWeek(),
            'end_date' => today()->addWeeks(2),
        ]);

        $this->travelTo(today()->setTime(17, 30));

        $this->assertTrue(
            $this->loadSeatsTaken($batch->fresh())->acceptsRegistration(),
            'Batch yang diiklankan ditutup hari ini seharusnya masih menerima pendaftar sampai tengah malam.',
        );
    }

    #[Test]
    public function pendaftaran_batch_tertutup_keesokan_harinya(): void
    {
        $batch = Batch::factory()->create([
            'registration_closes_at' => today(),
            'start_date' => today()->addWeek(),
            'end_date' => today()->addWeeks(2),
        ]);

        $this->travelTo(today()->addDay()->setTime(8, 0));

        $this->assertFalse($this->loadSeatsTaken($batch->fresh())->acceptsRegistration());
    }

    #[Test]
    public function sertifikat_masih_berlaku_sepanjang_hari_terakhirnya(): void
    {
        $certificate = Certificate::factory()->create(['valid_until' => today()->toDateString()]);

        $this->travelTo(today()->setTime(9, 0));

        $this->assertTrue($certificate->fresh()->isValid());
    }

    #[Test]
    public function sertifikat_kedaluwarsa_keesokan_harinya(): void
    {
        $certificate = Certificate::factory()->create(['valid_until' => today()->toDateString()]);

        $this->travelTo(today()->addDay()->setTime(9, 0));

        $this->assertFalse($certificate->fresh()->isValid());
    }

    /**
     * Saringan bulan di jadwal publik pernah melompat ke bulan berikutnya
     * bila halaman dibuka pada tanggal 29–31: Carbon mewarisi TANGGAL hari
     * ini untuk komponen yang tidak disebut format, sehingga "2026-02"
     * menjadi "31 Februari" lalu ternormalisasi ke bulan Maret.
     */
    #[Test]
    public function saringan_bulan_tidak_melompat_walau_dibuka_tanggal_tiga_puluh_satu(): void
    {
        $this->travelTo('2026-01-31 10:00:00');

        $scheme = TrainingScheme::factory()->create(['is_published' => true]);

        $februari = Batch::factory()->for($scheme, 'scheme')->create([
            'start_date' => '2026-02-18',
            'end_date' => '2026-02-20',
            'company_id' => null,
        ]);
        Batch::factory()->for($scheme, 'scheme')->create([
            'start_date' => '2026-03-18',
            'end_date' => '2026-03-20',
            'company_id' => null,
        ]);

        $this->get(route('batches.index', ['bulan' => '2026-02']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('batches.data', 1)
                ->where('batches.data.0.code', $februari->code));
    }
}
