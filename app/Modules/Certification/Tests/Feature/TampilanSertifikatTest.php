<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Tests\Feature;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Services\CertificatePdfRenderer;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Isi sertifikat resmi.
 *
 * Yang diuji di sini keterangannya, bukan rupanya — rupa PDF tidak dapat
 * diperiksa tes. Tetapi keterangan yang salah atau hilang jauh lebih
 * mahal daripada tata letak yang meleset: sertifikat adalah dokumen yang
 * dibawa alumni melamar kerja, dan kesalahannya baru ketahuan setelah
 * tercetak dan diserahkan.
 */
class TampilanSertifikatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function renderer(): CertificatePdfRenderer
    {
        return app(CertificatePdfRenderer::class);
    }

    private function skema(array $atribut = []): TrainingScheme
    {
        return TrainingScheme::factory()->create($atribut);
    }

    private function sertifikatDariPelatihan(TrainingScheme $skema, array $batchAtribut = []): Certificate
    {
        $batch = Batch::factory()->create([
            'training_scheme_id' => $skema->id,
            ...$batchAtribut,
        ]);

        $enrollment = Enrollment::factory()->create(['batch_id' => $batch->id]);

        return Certificate::factory()->create([
            'enrollment_id' => $enrollment->id,
            'training_scheme_id' => $skema->id,
            'user_id' => $enrollment->user_id,
        ]);
    }

    #[Test]
    public function sertifikat_pelatihan_tercetak_utuh(): void
    {
        $pdf = $this->renderer()->render($this->sertifikatDariPelatihan($this->skema()));

        $this->assertStringStartsWith('%PDF', $pdf);
    }

    /**
     * Pagar yang sebenarnya.
     *
     * Sertifikat kursus daring tidak punya pendaftaran pelatihan maupun
     * skema — kolom keduanya nullable. Sebelum ini, properti relasinya
     * dijanjikan analisa statis selalu ada, dan sertifikat kursus pertama
     * yang dicetak akan menabrak galat fatal di produksi.
     */
    #[Test]
    public function sertifikat_tanpa_pendaftaran_dan_skema_tetap_tercetak(): void
    {
        $certificate = Certificate::factory()->create([
            'enrollment_id' => null,
            'training_scheme_id' => null,
        ]);

        $pdf = $this->renderer()->render($certificate);

        $this->assertStringStartsWith('%PDF', $pdf);
    }

    #[Test]
    public function kurikulum_dipasangkan_indonesia_dan_inggris_menurut_urutannya(): void
    {
        $skema = $this->skema([
            'learning_outcomes' => ['Unit Pertama', 'Unit Kedua'],
            'learning_outcomes_en' => ['First Unit', 'Second Unit'],
        ]);

        $html = $this->renderHtml($this->sertifikatDariPelatihan($skema));

        $this->assertStringContainsString('Unit Pertama', $html);
        $this->assertStringContainsString('First Unit', $html);
        $this->assertStringContainsString('Unit Kedua', $html);
        $this->assertStringContainsString('Second Unit', $html);
    }

    /**
     * Satu sisi yang tertinggal tidak boleh menghilangkan sisi lainnya
     * dari lampiran: staf yang baru menerjemahkan separuh daftarnya tetap
     * harus melihat seluruh unitnya tercetak.
     */
    #[Test]
    public function unit_tanpa_terjemahan_tetap_tercetak(): void
    {
        $skema = $this->skema([
            'learning_outcomes' => ['Unit Pertama', 'Unit Tanpa Terjemahan'],
            'learning_outcomes_en' => ['First Unit'],
        ]);

        $html = $this->renderHtml($this->sertifikatDariPelatihan($skema));

        /*
         * Sekali, bukan dua kali. Menyalin teks Indonesia ke baris
         * Inggris juga membuat unitnya "tercetak", tetapi hasilnya
         * lampiran yang mengaku menerjemahkan padahal mengulang.
         */
        $this->assertSame(1, substr_count($html, 'Unit Tanpa Terjemahan'));
    }

    #[Test]
    public function skema_tanpa_kurikulum_menjelaskan_kekosongannya(): void
    {
        $html = $this->renderHtml($this->sertifikatDariPelatihan($this->skema([
            'learning_outcomes' => null,
            'learning_outcomes_en' => null,
        ])));

        $this->assertStringContainsString('belum dicantumkan', $html);
    }

    /**
     * Bulan yang sama tidak disebut dua kali — "23 – 25 November 2026",
     * bukan "23 November 2026 – 25 November 2026".
     */
    #[Test]
    public function periode_sebulan_ditulis_ringkas(): void
    {
        $certificate = $this->sertifikatDariPelatihan($this->skema(), [
            'start_date' => '2026-11-23',
            'end_date' => '2026-11-25',
        ]);

        $this->assertStringContainsString('23 – 25 November 2026', $this->renderHtml($certificate));
    }

    #[Test]
    public function periode_lintas_bulan_menyebut_keduanya(): void
    {
        $certificate = $this->sertifikatDariPelatihan($this->skema(), [
            'start_date' => '2026-11-30',
            'end_date' => '2026-12-02',
        ]);

        $html = $this->renderHtml($certificate);

        $this->assertStringContainsString('30 November 2026', $html);
        $this->assertStringContainsString('2 Desember 2026', $html);
    }

    /**
     * Durasi diambil dari skemanya. Skema yang belum terisi tidak boleh
     * menghasilkan "0 Jam Pelajaran" — angka yang salah lebih buruk
     * daripada tanda hubung yang jujur.
     */
    #[Test]
    public function durasi_kosong_ditulis_tanda_hubung_bukan_nol(): void
    {
        $html = $this->renderHtml($this->sertifikatDariPelatihan($this->skema([
            'duration_hours' => null,
            'duration_days' => null,
        ])));

        $this->assertStringNotContainsString('0 Jam Pelajaran', $html);
    }

    /**
     * Berkas sementara dompdf harus tinggal di dalam storage.
     *
     * Dompdf memanggil Imagick untuk PNG bertransparansi — logo,
     * stempel, dan tanda tangan semuanya begitu — dan Imagick menulis
     * berkas antara lebih dulu. Hosting produksi mengunci open_basedir
     * sehingga /tmp tidak terjangkau: tempnam() mengembalikan false, dan
     * unduhan sertifikat berakhir 500 dengan pesan "File(.png) is not
     * within the allowed path(s)" yang tidak menyebut tmp sama sekali.
     *
     * Harus diatur lewat config, BUKAN setOption() pada instansnya:
     * dompdf membangun kanvasnya — beserta objek yang memegang jalur
     * ini — di dalam konstruktornya, sehingga opsi yang disetel
     * sesudahnya tidak pernah sampai. Itulah sebab perbaikan pertama
     * tidak mengubah apa pun di produksi.
     *
     * Tidak dapat diuji dengan menirukan open_basedir — pengaturan itu
     * tidak dapat diubah saat berjalan. Yang dijaga di sini dua hal yang
     * dapat diperiksa: jalurnya berada di dalam storage, dan
     * direktorinya benar-benar dibuat sebelum dompdf memerlukannya.
     */
    #[Test]
    public function berkas_sementara_dompdf_berada_di_dalam_storage(): void
    {
        $jalur = (string) config('dompdf.options.temp_dir');

        $this->assertStringStartsWith(storage_path(), $jalur);

        if (is_dir($jalur)) {
            rmdir($jalur);
        }

        $this->renderer()->render($this->sertifikatDariPelatihan($this->skema()));

        $this->assertDirectoryExists($jalur);
    }

    /**
     * Alamat verifikasi yang tercetak adalah domain terdaftarnya.
     *
     * Lembar yang sudah beredar menyebut `academykita.co.id`. Host
     * penyaji situs boleh berpindah ke `www.` mengikuti pengalihan di
     * Cloudflare, tetapi yang tercetak di kertas tidak dapat ditarik
     * kembali — dan dua lembar dari lembaga yang sama tidak boleh
     * menyebut dua alamat verifikasi yang berbeda.
     */
    #[Test]
    public function alamat_verifikasi_yang_tercetak_tidak_ikut_berpindah_ke_www(): void
    {
        config(['app.url' => 'https://www.academykita.co.id']);

        $html = $this->renderHtml($this->sertifikatDariPelatihan($this->skema()));

        $this->assertStringContainsString('ACADEMYKITA.CO.ID', $html);
        $this->assertStringNotContainsString('WWW.ACADEMYKITA.CO.ID', $html);
    }

    /**
     * HTML yang dicetak, bukan PDF-nya.
     *
     * Isi PDF terkompresi dan tidak terbaca tes; tanpa ini satu-satunya
     * yang dapat dipastikan adalah bahwa berkasnya terbentuk — bukan
     * bahwa nama, periode, dan kurikulumnya benar. Datanya diambil dari
     * renderer yang sama, jadi yang diperiksa memang yang dicetak.
     */
    private function renderHtml(Certificate $certificate): string
    {
        return view('pdf.certificate', $this->renderer()->viewData($certificate))->render();
    }
}
