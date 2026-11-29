<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Tests\Feature;

use App\Modules\Certification\Jobs\MarkExpiredCertificates;
use App\Modules\Certification\Models\Certificate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Verifikasi sertifikat untuk umum.
 */
class CertificateVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Batas laju halaman ini ketat (10 per menit). Tanpa dibersihkan,
        // satu pengujian menghabiskan jatah pengujian berikutnya.
        Cache::flush();
    }

    #[Test]
    public function anyone_can_verify_a_certificate_without_logging_in(): void
    {
        $certificate = Certificate::factory()->create(['holder_name' => 'Budi Santoso']);

        $this->get(route('certificates.verify', ['token' => $certificate->verification_token]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/verifikasi/hasil')
                ->where('certificate.holder_name', 'Budi Santoso')
                ->where('certificate.is_valid', true));
    }

    #[Test]
    public function an_unknown_token_reports_not_found_instead_of_erroring(): void
    {
        $this->get(route('certificates.verify', ['token' => str_repeat('x', 32)]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('certificate', null));
    }

    /**
     * Sertifikat yang dicabut TETAP dapat ditemukan. Menyembunyikannya akan
     * membuat pemeriksa menyimpulkan "nomor palsu", padahal yang benar
     * adalah "pernah terbit, lalu dicabut".
     */
    #[Test]
    public function a_revoked_certificate_is_found_but_reported_invalid(): void
    {
        $certificate = Certificate::factory()->revoked()->create();

        $this->get(route('certificates.verify', ['token' => $certificate->verification_token]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('certificate.is_valid', false)
                ->where('certificate.revocation_reason', 'Data peserta tidak sesuai.'));
    }

    /**
     * Penandaan kedaluwarsa berjalan sekali sehari. Di antara dua jalannya,
     * halaman verifikasi harus sudah menyatakan tidak berlaku.
     */
    #[Test]
    public function an_expired_certificate_is_invalid_before_the_daily_job_runs(): void
    {
        $certificate = Certificate::factory()
            ->expiring(now()->subDay()->toDateString())
            ->create();

        $this->get(route('certificates.verify', ['token' => $certificate->verification_token]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('certificate.is_valid', false));
    }

    #[Test]
    public function the_daily_job_marks_expired_certificates_but_leaves_revoked_ones_alone(): void
    {
        $expired = Certificate::factory()->expiring(now()->subDay()->toDateString())->create();
        $revoked = Certificate::factory()->revoked()->expiring(now()->subDay()->toDateString())->create();
        $valid = Certificate::factory()->expiring(now()->addYear()->toDateString())->create();

        (new MarkExpiredCertificates)->handle();

        $this->assertSame('expired', $expired->refresh()->status->value);
        $this->assertSame('revoked', $revoked->refresh()->status->value);
        $this->assertSame('issued', $valid->refresh()->status->value);
    }

    #[Test]
    public function lookup_by_number_redirects_to_the_token_url(): void
    {
        $certificate = Certificate::factory()->create();

        $this->post(route('certificates.verify.lookup'), [
            'certificate_number' => $certificate->certificate_number,
        ])->assertRedirect(route('certificates.verify', [
            'token' => $certificate->verification_token,
        ]));
    }

    #[Test]
    public function an_unknown_number_returns_an_error_rather_than_a_blank_result(): void
    {
        $this->post(route('certificates.verify.lookup'), [
            'certificate_number' => 'KITA/TIDAK/ADA/000001',
        ])->assertSessionHasErrors('certificate_number');
    }

    /**
     * Halaman ini satu-satunya tempat nomor sertifikat dapat dicoba dari
     * luar. Tanpa batas laju, seluruh korpus dapat disapu dengan skrip.
     */
    #[Test]
    public function verification_is_rate_limited(): void
    {
        $certificate = Certificate::factory()->create();
        $url = route('certificates.verify', ['token' => $certificate->verification_token]);

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->get($url)->assertOk();
        }

        $this->get($url)->assertStatus(429);
    }

    /**
     * Halaman hasil memuat nama pemegangnya. Terindeks mesin pencari, nama
     * setiap alumni beserta pelatihannya menjadi dapat dicari siapa pun.
     */
    #[Test]
    public function the_result_page_is_marked_noindex(): void
    {
        $certificate = Certificate::factory()->create();

        $this->get(route('certificates.verify', ['token' => $certificate->verification_token]))
            ->assertSee('name="robots" content="noindex, follow"', false);
    }

    #[Test]
    public function it_never_exposes_the_holder_nik(): void
    {
        $certificate = Certificate::factory()->create(['holder_nik' => '3401234567890001']);

        $this->get(route('certificates.verify', ['token' => $certificate->verification_token]))
            ->assertOk()
            ->assertDontSee('3401234567890001');
    }
}
