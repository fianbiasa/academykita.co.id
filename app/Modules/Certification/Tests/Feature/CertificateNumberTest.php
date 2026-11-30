<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Tests\Feature;

use App\Modules\Certification\Enums\CertificateType;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Services\CertificateNumberGenerator;
use App\Modules\Certification\Services\CertificatePdfRenderer;
use App\Modules\Platform\Contracts\SettingStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Penomoran sertifikat dan pembuatan berkas PDF-nya.
 */
class CertificateNumberTest extends TestCase
{
    use RefreshDatabase;

    private function generator(): CertificateNumberGenerator
    {
        return app(CertificateNumberGenerator::class);
    }

    private function setFormat(string $format): void
    {
        app(SettingStore::class)->set(CertificateNumberGenerator::FORMAT_SETTING, $format);
    }

    #[Test]
    public function it_starts_at_one_and_pads_the_sequence(): void
    {
        $this->assertSame(
            'KITA/AK3U/'.now()->year.'/000001',
            $this->generator()->next(CertificateType::Pelatihan, 'AK3U'),
        );
    }

    #[Test]
    public function it_continues_from_the_highest_existing_sequence(): void
    {
        Certificate::factory()->create([
            'certificate_number' => 'KITA/AK3U/'.now()->year.'/000041',
            'issued_at' => now()->toDateString(),
        ]);

        $this->assertStringEndsWith(
            '/000042',
            $this->generator()->next(CertificateType::Pelatihan, 'AK3U'),
        );
    }

    /**
     * Nomor yang sudah terbit tetap dipakai meskipun sertifikatnya dicabut.
     * Menghitung jumlah baris "aktif" akan menghasilkan nomor yang bentrok.
     */
    #[Test]
    public function a_revoked_certificate_still_consumes_its_number(): void
    {
        Certificate::factory()->revoked()->create([
            'certificate_number' => 'KITA/AK3U/'.now()->year.'/000007',
            'issued_at' => now()->toDateString(),
        ]);

        $this->assertStringEndsWith(
            '/000008',
            $this->generator()->next(CertificateType::Pelatihan, 'AK3U'),
        );
    }

    #[Test]
    public function the_sequence_restarts_each_year(): void
    {
        Certificate::factory()->create([
            'certificate_number' => 'KITA/AK3U/'.now()->subYear()->year.'/000120',
            'issued_at' => now()->subYear()->toDateString(),
        ]);

        $this->assertStringEndsWith(
            '/000001',
            $this->generator()->next(CertificateType::Pelatihan, 'AK3U'),
        );
    }

    #[Test]
    public function the_format_is_configurable_and_substitutes_every_placeholder(): void
    {
        $this->setFormat('{TIPE}-{KODE_SKEMA}-{BULAN}{TAHUN}-{URUT}');

        $this->assertSame(
            'KMP-AK3U-'.now()->format('m').now()->year.'-000001',
            $this->generator()->next(CertificateType::Kompetensi, 'AK3U'),
        );
    }

    /**
     * Format tanpa {URUT} membuat setiap sertifikat bernomor sama dan
     * ditolak indeks unik. Pengaturan seperti itu diabaikan.
     */
    #[Test]
    public function a_format_without_a_sequence_falls_back_to_the_default(): void
    {
        $this->setFormat('KITA/{TAHUN}');

        $this->assertSame(
            'KITA/UMUM/'.now()->year.'/000001',
            $this->generator()->next(CertificateType::Pelatihan, null),
        );
    }

    // --- Berkas PDF ---------------------------------------------------------

    #[Test]
    public function it_renders_a_pdf_carrying_the_certificate_number(): void
    {
        $certificate = Certificate::factory()->create();

        $pdf = app(CertificatePdfRenderer::class)->render($certificate);

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(1000, strlen($pdf));
    }

    /**
     * Nomor resmi memuat garis miring, yang di dalam nama berkas adalah
     * pemisah direktori.
     */
    #[Test]
    public function the_download_name_contains_no_path_separators(): void
    {
        $certificate = Certificate::factory()->create([
            'certificate_number' => 'KITA/AK3U/2026/000001',
        ]);

        $name = app(CertificatePdfRenderer::class)->downloadName($certificate);

        $this->assertStringNotContainsString('/', $name);
        $this->assertSame('Sertifikat-KITA-AK3U-2026-000001.pdf', $name);
    }

    /**
     * Sertifikat adalah dokumen resmi. Jenis, penerbit, dan statusnya harus
     * tercetak sama dengan yang tercatat saat diterbitkan — bukan mengikuti
     * bahasa yang kebetulan sedang dipilih pembacanya di situs.
     */
    #[Test]
    public function the_pdf_is_always_rendered_in_indonesian(): void
    {
        $certificate = Certificate::factory()->create();

        $localeSaatMencetak = null;

        View::composer('pdf.certificate', function () use (&$localeSaatMencetak): void {
            $localeSaatMencetak = app()->getLocale();
        });

        app()->setLocale('en');

        app(CertificatePdfRenderer::class)->render($certificate);

        $this->assertSame('id', $localeSaatMencetak);

        // Bahasa pembacanya dikembalikan: halaman setelah unduhan tidak
        // boleh ikut berganti menjadi Indonesia.
        $this->assertSame('en', app()->getLocale());
    }
}
