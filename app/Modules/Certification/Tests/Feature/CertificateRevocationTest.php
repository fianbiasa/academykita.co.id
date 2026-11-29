<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Tests\Feature;

use App\Modules\Certification\Enums\CertificateStatus;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pencabutan sertifikat dan akses peserta terhadap sertifikatnya sendiri.
 */
class CertificateRevocationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function reason(): array
    {
        return ['reason' => 'Peserta terbukti tidak mengikuti uji kompetensi.'];
    }

    #[Test]
    public function an_owner_can_revoke_a_certificate(): void
    {
        $certificate = Certificate::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.certificates.revoke', $certificate), $this->reason())
            ->assertRedirect();

        $certificate->refresh();

        $this->assertSame(CertificateStatus::Revoked, $certificate->status);
        $this->assertNotNull($certificate->revoked_at);
        $this->assertFalse($certificate->isValid());
    }

    /**
     * Nomor yang dicabut sudah beredar di tangan pemegangnya dan tercatat
     * pada laporan ke LSP. Keputusan itu terlalu berat untuk staf harian.
     */
    #[Test]
    public function staff_cannot_revoke_a_certificate(): void
    {
        $certificate = Certificate::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.certificates.revoke', $certificate), $this->reason())
            ->assertForbidden();

        $this->assertSame(CertificateStatus::Issued, $certificate->refresh()->status);
    }

    #[Test]
    public function revocation_requires_a_written_reason(): void
    {
        $certificate = Certificate::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.certificates.revoke', $certificate), ['reason' => 'salah'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(CertificateStatus::Issued, $certificate->refresh()->status);
    }

    #[Test]
    public function a_certificate_cannot_be_revoked_twice(): void
    {
        $certificate = Certificate::factory()->revoked()->create();
        $originalReason = $certificate->revocation_reason;

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.certificates.revoke', $certificate), $this->reason())
            ->assertSessionHasErrors('reason');

        $this->assertSame($originalReason, $certificate->refresh()->revocation_reason);
    }

    // --- Akses peserta ------------------------------------------------------

    #[Test]
    public function a_participant_sees_only_their_own_certificates(): void
    {
        $participant = User::factory()->participant()->create();

        Certificate::factory()->create(['user_id' => $participant->id]);
        Certificate::factory()->create();

        $this->actingAs($participant)
            ->get(route('peserta.certificates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('participant/certificates/index')
                ->has('certificates', 1)
                ->where('certificates.0.number', Certificate::where('user_id', $participant->id)
                    ->value('certificate_number')));
    }

    #[Test]
    public function a_participant_cannot_download_someone_elses_certificate(): void
    {
        $certificate = Certificate::factory()->create();

        $this->actingAs(User::factory()->participant()->create())
            ->get(route('peserta.certificates.download', $certificate))
            ->assertForbidden();
    }

    /**
     * Sertifikat yang dicabut tetap dapat diunduh pemegangnya: berkasnya
     * sendiri menyatakan statusnya, dan menyembunyikannya hanya membuat
     * peserta mengira sistemnya rusak.
     */
    #[Test]
    public function a_participant_can_download_their_own_revoked_certificate(): void
    {
        $participant = User::factory()->participant()->create();
        $certificate = Certificate::factory()->revoked()->create(['user_id' => $participant->id]);

        $response = $this->actingAs($participant)
            ->get(route('peserta.certificates.download', $certificate))
            ->assertOk();

        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
        $response->assertHeader('Content-Type', 'application/pdf');
    }
}
