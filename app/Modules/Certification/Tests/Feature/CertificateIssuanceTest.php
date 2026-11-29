<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Tests\Feature;

use App\Modules\Certification\Enums\AssessmentResult;
use App\Modules\Certification\Enums\AssessmentType;
use App\Modules\Certification\Enums\CertificateStatus;
use App\Modules\Certification\Enums\CertificateType;
use App\Modules\Certification\Jobs\GenerateCertificatePdf;
use App\Modules\Certification\Models\Assessment;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Enrollment\Enums\AttendanceStatus;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Attendance;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Models\BatchSession;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Penerbitan sertifikat per batch.
 */
class CertificateIssuanceTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        return User::factory()->staff()->create();
    }

    /**
     * Seorang peserta pada sebuah batch, lengkap dengan satu sesi dan
     * presensi hadir — keadaan yang seharusnya layak terbit.
     */
    private function readyEnrollment(?Batch $batch = null): Enrollment
    {
        $batch ??= Batch::factory()->create();

        $enrollment = Enrollment::factory()->create([
            'batch_id' => $batch->id,
            'status' => EnrollmentStatus::Verified,
        ]);

        $session = BatchSession::factory()->create(['batch_id' => $batch->id]);

        Attendance::create([
            'batch_session_id' => $session->id,
            'enrollment_id' => $enrollment->id,
            'status' => AttendanceStatus::Present,
            'method' => 'manual',
        ]);

        return $enrollment;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Enrollment $enrollment, array $overrides = []): array
    {
        return array_merge([
            'batch_id' => $enrollment->batch_id,
            'type' => CertificateType::Pelatihan->value,
            'issuer' => 'kita',
            'enrollment_ids' => [$enrollment->id],
        ], $overrides);
    }

    // --- Kelayakan ----------------------------------------------------------

    #[Test]
    public function it_issues_a_certificate_for_an_eligible_participant(): void
    {
        Queue::fake();

        $enrollment = $this->readyEnrollment();

        $this->actingAs($this->staff())
            ->post(route('admin.certificates.issue.store'), $this->payload($enrollment))
            ->assertRedirect();

        $certificate = Certificate::where('enrollment_id', $enrollment->id)->first();

        $this->assertNotNull($certificate);
        $this->assertSame(CertificateStatus::Issued, $certificate->status);
        $this->assertSame($enrollment->user_id, $certificate->user_id);

        Queue::assertPushed(GenerateCertificatePdf::class);
    }

    #[Test]
    public function it_refuses_a_participant_below_the_attendance_minimum(): void
    {
        $batch = Batch::factory()->create();
        $enrollment = Enrollment::factory()->create([
            'batch_id' => $batch->id,
            'status' => EnrollmentStatus::Verified,
        ]);

        // Dua sesi, hadir sekali: 50%, di bawah ambang 80%.
        foreach (range(1, 2) as $index) {
            $session = BatchSession::factory()->create(['batch_id' => $batch->id]);

            Attendance::create([
                'batch_session_id' => $session->id,
                'enrollment_id' => $enrollment->id,
                'status' => $index === 1 ? AttendanceStatus::Present : AttendanceStatus::Absent,
                'method' => 'manual',
            ]);
        }

        $this->actingAs($this->staff())
            ->post(route('admin.certificates.issue.store'), $this->payload($enrollment))
            ->assertSessionHasErrors('enrollment_ids');

        $this->assertSame(0, Certificate::count());
    }

    #[Test]
    public function it_refuses_an_unverified_enrollment(): void
    {
        $enrollment = $this->readyEnrollment();
        $enrollment->update(['status' => EnrollmentStatus::PendingPayment]);

        $this->actingAs($this->staff())
            ->post(route('admin.certificates.issue.store'), $this->payload($enrollment))
            ->assertSessionHasErrors('enrollment_ids');

        $this->assertSame(0, Certificate::count());
    }

    #[Test]
    public function a_competency_certificate_requires_a_competent_assessment(): void
    {
        Queue::fake();

        $enrollment = $this->readyEnrollment();
        $payload = $this->payload($enrollment, ['type' => CertificateType::Kompetensi->value]);

        $this->actingAs($this->staff())
            ->post(route('admin.certificates.issue.store'), $payload)
            ->assertSessionHasErrors('enrollment_ids');

        Assessment::factory()->create([
            'enrollment_id' => $enrollment->id,
            'type' => AssessmentType::Asesmen,
            'result' => AssessmentResult::Kompeten,
        ]);

        $this->actingAs($this->staff())
            ->post(route('admin.certificates.issue.store'), $payload)
            ->assertRedirect();

        $this->assertSame(1, Certificate::count());
    }

    // --- Keutuhan data ------------------------------------------------------

    #[Test]
    public function it_does_not_issue_twice_for_the_same_enrollment(): void
    {
        Queue::fake();

        $enrollment = $this->readyEnrollment();
        $payload = $this->payload($enrollment);

        $this->actingAs($this->staff())->post(route('admin.certificates.issue.store'), $payload);
        $this->actingAs($this->staff())->post(route('admin.certificates.issue.store'), $payload);

        $this->assertSame(1, Certificate::count());
    }

    /**
     * Daftar yang dikirim peramban tidak dipercaya: kelayakan dihitung
     * ulang di server, sehingga id peserta yang disisipkan tangan tetap
     * ditolak.
     */
    #[Test]
    public function it_ignores_ineligible_ids_submitted_alongside_eligible_ones(): void
    {
        Queue::fake();

        $batch = Batch::factory()->create();
        $eligible = $this->readyEnrollment($batch);

        $ineligible = Enrollment::factory()->create([
            'batch_id' => $batch->id,
            'status' => EnrollmentStatus::PendingPayment,
        ]);

        $this->actingAs($this->staff())
            ->post(route('admin.certificates.issue.store'), $this->payload($eligible, [
                'enrollment_ids' => [$eligible->id, $ineligible->id],
            ]))
            ->assertRedirect();

        $this->assertSame(1, Certificate::count());
        $this->assertNull(Certificate::where('enrollment_id', $ineligible->id)->first());
    }

    /**
     * Isi sertifikat adalah salinan, bukan rujukan. Nama yang berubah
     * setelah terbit tidak boleh mengubah dokumen yang sudah beredar.
     */
    #[Test]
    public function it_freezes_the_holder_name_at_issue_time(): void
    {
        Queue::fake();

        $enrollment = $this->readyEnrollment();
        $originalName = $enrollment->participant->name;

        $this->actingAs($this->staff())
            ->post(route('admin.certificates.issue.store'), $this->payload($enrollment));

        $enrollment->participant->update(['name' => 'Nama Sudah Diubah']);

        $certificate = Certificate::where('enrollment_id', $enrollment->id)->firstOrFail();

        $this->assertSame($originalName, $certificate->holder_name);
    }

    #[Test]
    public function a_participant_cannot_reach_the_issuance_page(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get(route('admin.certificates.issue'))
            ->assertForbidden();
    }
}
