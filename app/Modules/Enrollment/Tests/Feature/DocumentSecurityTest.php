<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Tests\Feature;

use App\Modules\Enrollment\Actions\UploadEnrollmentDocument;
use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Shared\Enums\ReviewStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DocumentSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('private');
    }

    private function uploadFor(Enrollment $enrollment): EnrollmentDocument
    {
        return app(UploadEnrollmentDocument::class)->handle(
            $enrollment,
            DocumentType::Ktp,
            UploadedFile::fake()->image('KTP Budi Santoso.jpg'),
        );
    }

    private function signedUrl(EnrollmentDocument $document): string
    {
        return URL::temporarySignedRoute(
            'documents.show',
            now()->addMinutes(15),
            ['document' => $document->getKey()],
        );
    }

    #[Test]
    public function berkas_disimpan_di_disk_privat_dengan_nama_teracak(): void
    {
        $document = $this->uploadFor(Enrollment::factory()->create());

        Storage::disk('private')->assertExists($document->file_path);
        $this->assertStringNotContainsString('Budi Santoso', $document->file_path);
        $this->assertStringStartsWith('pendaftaran/', $document->file_path);
    }

    #[Test]
    public function path_berkas_tidak_pernah_terkirim_ke_klien(): void
    {
        $document = $this->uploadFor(Enrollment::factory()->create());

        $this->assertArrayNotHasKey('file_path', $document->toArray());
    }

    #[Test]
    public function pemilik_dapat_membuka_berkasnya_sendiri(): void
    {
        $enrollment = Enrollment::factory()->create();
        $document = $this->uploadFor($enrollment);

        $this->actingAs($enrollment->participant)
            ->get($this->signedUrl($document))
            ->assertOk();
    }

    #[Test]
    public function peserta_lain_tidak_dapat_membuka_berkas_milik_orang(): void
    {
        $document = $this->uploadFor(Enrollment::factory()->create());

        $this->actingAs(User::factory()->participant()->create())
            ->get($this->signedUrl($document))
            ->assertForbidden();
    }

    #[Test]
    public function staf_dapat_membuka_berkas_untuk_verifikasi(): void
    {
        $document = $this->uploadFor(Enrollment::factory()->create());

        $this->actingAs(User::factory()->staff()->create())
            ->get($this->signedUrl($document))
            ->assertOk();
    }

    #[Test]
    public function mentor_tidak_dapat_membuka_berkas_peserta(): void
    {
        $document = $this->uploadFor(Enrollment::factory()->create());

        $this->actingAs(User::factory()->mentor()->create())
            ->get($this->signedUrl($document))
            ->assertForbidden();
    }

    #[Test]
    public function url_tanpa_tanda_tangan_ditolak(): void
    {
        $enrollment = Enrollment::factory()->create();
        $document = $this->uploadFor($enrollment);

        $this->actingAs($enrollment->participant)
            ->get("/berkas/{$document->id}")
            ->assertForbidden();
    }

    #[Test]
    public function url_bertanda_tangan_yang_kedaluwarsa_ditolak(): void
    {
        $enrollment = Enrollment::factory()->create();
        $document = $this->uploadFor($enrollment);

        $url = URL::temporarySignedRoute(
            'documents.show',
            now()->addMinutes(15),
            ['document' => $document->getKey()],
        );

        $this->travel(16)->minutes();

        $this->actingAs($enrollment->participant)->get($url)->assertForbidden();
    }

    #[Test]
    public function tamu_tidak_dapat_membuka_berkas_meski_tautannya_sah(): void
    {
        $document = $this->uploadFor(Enrollment::factory()->create());

        $this->get($this->signedUrl($document))->assertRedirect('/login');
    }

    #[Test]
    public function mengunggah_ulang_jenis_berkas_yang_sama_mengganti_yang_lama(): void
    {
        $enrollment = Enrollment::factory()->create();

        $first = $this->uploadFor($enrollment);
        $second = $this->uploadFor($enrollment);

        $this->assertSame(1, $enrollment->documents()->count());
        $this->assertModelMissing($first);
        Storage::disk('private')->assertMissing($first->file_path);
        Storage::disk('private')->assertExists($second->file_path);
    }

    #[Test]
    public function berkas_wajib_yang_belum_lengkap_terdeteksi(): void
    {
        $enrollment = Enrollment::factory()->create();
        $this->uploadFor($enrollment);

        $missing = $enrollment->fresh()->load('documents')->missingRequiredDocuments();

        $this->assertSame(
            [DocumentType::Ijazah, DocumentType::PasFoto],
            $missing,
        );
    }

    #[Test]
    public function berkas_yang_ditolak_dihitung_sebagai_belum_lengkap(): void
    {
        $enrollment = Enrollment::factory()->create();
        $document = $this->uploadFor($enrollment);
        $document->update(['status' => ReviewStatus::Rejected]);

        $this->assertContains(
            DocumentType::Ktp,
            $enrollment->fresh()->load('documents')->missingRequiredDocuments(),
        );
    }
}
