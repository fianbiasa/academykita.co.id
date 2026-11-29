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
use App\Modules\Certification\Models\Assessment;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Shared\Models\MentorProfile;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Asesmen kompetensi oleh asesor.
 */
class AssessmentTest extends TestCase
{
    use RefreshDatabase;

    private function assessor(bool $licensed = true): User
    {
        $mentor = User::factory()->mentor()->create();

        MentorProfile::create([
            'user_id' => $mentor->id,
            'is_assessor' => $licensed,
            'is_published' => true,
        ]);

        return $mentor->refresh();
    }

    /**
     * @return array{0: User, 1: Enrollment}
     */
    private function assignedTo(User $mentor): array
    {
        $enrollment = Enrollment::factory()->create(['status' => EnrollmentStatus::Verified]);
        $enrollment->batch->mentors()->attach($mentor->id);

        return [$mentor, $enrollment];
    }

    /**
     * @return array<string, string>
     */
    private function payload(AssessmentResult $result = AssessmentResult::Kompeten): array
    {
        return [
            'type' => AssessmentType::Asesmen->value,
            'method' => 'tatap_muka',
            'result' => $result->value,
            'score' => '88',
            'conducted_at' => now()->subDay()->toDateString(),
            'lsp_name' => 'LSP K3 Nusantara',
        ];
    }

    // --- Kewenangan ---------------------------------------------------------

    #[Test]
    public function asesor_berlisensi_dapat_mencatat_hasil_asesmen(): void
    {
        [$mentor, $enrollment] = $this->assignedTo($this->assessor());

        $this->actingAs($mentor)
            ->post("/mentor/asesmen/{$enrollment->id}", $this->payload())
            ->assertSessionHasNoErrors();

        $assessment = Assessment::firstOrFail();

        $this->assertSame(AssessmentResult::Kompeten, $assessment->result);
        $this->assertSame($mentor->id, $assessment->assessor_id);
    }

    /**
     * Lisensi asesor adalah syarat hukum penerbitan sertifikat kompetensi.
     */
    #[Test]
    public function mentor_tanpa_lisensi_asesor_ditolak(): void
    {
        [$mentor, $enrollment] = $this->assignedTo($this->assessor(licensed: false));

        $this->actingAs($mentor)
            ->post("/mentor/asesmen/{$enrollment->id}", $this->payload())
            ->assertForbidden();

        $this->assertSame(0, Assessment::count());
    }

    /**
     * Lisensi saja tidak cukup: tanpa pemeriksaan penugasan, asesor mana
     * pun dapat menilai peserta batch yang tidak ada hubungannya dengannya.
     */
    #[Test]
    public function asesor_tidak_dapat_menilai_peserta_batch_yang_bukan_tugasnya(): void
    {
        $mentor = $this->assessor();
        $this->assignedTo($mentor);

        $asing = Enrollment::factory()->create(['status' => EnrollmentStatus::Verified]);

        $this->actingAs($mentor)
            ->post("/mentor/asesmen/{$asing->id}", $this->payload())
            ->assertForbidden();

        $this->assertSame(0, Assessment::count());
    }

    #[Test]
    public function peserta_tidak_dapat_membuka_halaman_asesmen(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get('/mentor/asesmen')
            ->assertForbidden();
    }

    #[Test]
    public function asesor_melihat_peserta_batch_tugasnya(): void
    {
        [$mentor, $enrollment] = $this->assignedTo($this->assessor());

        $this->actingAs($mentor)
            ->get('/mentor/asesmen')
            ->assertOk()
            ->assertSee($enrollment->registration_number);
    }

    // --- Perubahan hasil ----------------------------------------------------

    #[Test]
    public function asesor_dapat_memperbarui_hasil_asesmen(): void
    {
        [$mentor, $enrollment] = $this->assignedTo($this->assessor());

        $assessment = Assessment::factory()->create(['enrollment_id' => $enrollment->id]);

        $this->actingAs($mentor)
            ->put("/mentor/asesmen/catatan/{$assessment->id}", $this->payload(AssessmentResult::BelumKompeten))
            ->assertSessionHasNoErrors();

        $this->assertSame(AssessmentResult::BelumKompeten, $assessment->fresh()?->result);
    }

    // --- Scope kompeten -----------------------------------------------------

    /**
     * Pra-asesmen hanya memastikan kesiapan peserta. Menghitungnya sebagai
     * penentu kompetensi akan melayakkan sertifikat atas uji yang belum
     * pernah dilakukan.
     */
    #[Test]
    public function pra_asesmen_tidak_dihitung_sebagai_penentu_kompetensi(): void
    {
        Assessment::factory()->competent()->create(['type' => AssessmentType::PraAsesmen]);

        $this->assertSame(0, Assessment::competent()->count());

        Assessment::factory()->competent()->create(['type' => AssessmentType::Asesmen]);

        $this->assertSame(1, Assessment::competent()->count());
    }
}
