<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Tests\Feature;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Events\EnrollmentVerified;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Learning\Actions\GrantCourseAccess;
use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Jobs\GrantCourseAccessForCourse;
use App\Modules\Learning\Jobs\GrantCourseAccessForEnrollment;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use ReflectionProperty;
use Tests\TestCase;

/**
 * Pembukaan akses kelas online saat pendaftaran diverifikasi.
 */
class CourseAccessTest extends TestCase
{
    use RefreshDatabase;

    private function enrollmentOn(TrainingScheme $scheme): Enrollment
    {
        return Enrollment::factory()->create([
            'batch_id' => Batch::factory()->create(['training_scheme_id' => $scheme->id]),
        ]);
    }

    private function runGrant(Enrollment $enrollment): int
    {
        return app(GrantCourseAccess::class)->forEnrollment($enrollment);
    }

    // --- Pemicu -------------------------------------------------------------

    #[Test]
    public function verifikasi_pendaftaran_mengantre_pembukaan_akses(): void
    {
        Queue::fake();

        $enrollment = Enrollment::factory()->create();

        EnrollmentVerified::dispatch($enrollment);

        Queue::assertPushed(
            GrantCourseAccessForEnrollment::class,
            fn (GrantCourseAccessForEnrollment $job): bool => (int) (new ReflectionProperty($job, 'enrollmentId'))
                ->getValue($job) === $enrollment->id,
        );
    }

    // --- Arah sebaliknya: kelas yang baru terbit ----------------------------

    /**
     * Peserta yang sudah terverifikasi LEBIH DULU tetap mendapat kelas
     * yang terbit kemudian.
     *
     * Tanpa ini, akses hanya pernah dibuka pada detik verifikasi, dan
     * kelas yang terbit sesudahnya tidak pernah sampai ke seorang pun.
     */
    #[Test]
    public function kelas_yang_baru_terbit_dibuka_bagi_peserta_skemanya_yang_sudah_ada(): void
    {
        $scheme = TrainingScheme::factory()->create();

        $lama = $this->enrollmentOn($scheme);
        $lama->update(['status' => EnrollmentStatus::Active]);

        $course = Course::factory()->create(['training_scheme_id' => $scheme->id]);

        $this->assertSame(1, app(GrantCourseAccess::class)->forCourse($course));

        $this->assertDatabaseHas('course_enrollments', [
            'course_id' => $course->id,
            'user_id' => $lama->user_id,
            'enrollment_id' => $lama->id,
        ]);
    }

    #[Test]
    public function kelas_draf_tidak_dibuka_bagi_siapa_pun(): void
    {
        $scheme = TrainingScheme::factory()->create();

        $this->enrollmentOn($scheme)->update(['status' => EnrollmentStatus::Verified]);

        $draf = Course::factory()->unpublished()->create(['training_scheme_id' => $scheme->id]);

        $this->assertSame(0, app(GrantCourseAccess::class)->forCourse($draf));
        $this->assertDatabaseCount('course_enrollments', 0);
    }

    /**
     * Yang belum menjadi peserta belum berhak atas kelasnya: ia akan
     * mendapat aksesnya sendiri lewat forEnrollment() begitu
     * pendaftarannya diverifikasi.
     */
    #[Test]
    public function pendaftaran_yang_belum_terverifikasi_tidak_ikut_dibuka(): void
    {
        $scheme = TrainingScheme::factory()->create();

        $this->enrollmentOn($scheme)->update(['status' => EnrollmentStatus::PendingPayment]);

        $course = Course::factory()->create(['training_scheme_id' => $scheme->id]);

        $this->assertSame(0, app(GrantCourseAccess::class)->forCourse($course));
    }

    #[Test]
    public function membuka_kelas_dua_kali_tidak_menggandakan_aksesnya(): void
    {
        $scheme = TrainingScheme::factory()->create();

        $this->enrollmentOn($scheme)->update(['status' => EnrollmentStatus::Active]);

        $course = Course::factory()->create(['training_scheme_id' => $scheme->id]);
        $grant = app(GrantCourseAccess::class);

        $this->assertSame(1, $grant->forCourse($course));
        $this->assertSame(0, $grant->forCourse($course));
        $this->assertDatabaseCount('course_enrollments', 1);
    }

    #[Test]
    public function menyimpan_kelas_terbit_mengantre_pembukaan_aksesnya(): void
    {
        Queue::fake();

        $scheme = TrainingScheme::factory()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.courses.store'), [
                'title' => 'Kelas Terbit',
                'slug' => 'kelas-terbit',
                'level' => 'dasar',
                'access_type' => CourseAccessType::EnrolledOnly->value,
                'training_scheme_id' => $scheme->id,
                'is_published' => '1',
            ])
            ->assertSessionHasNoErrors();

        $course = Course::where('slug', 'kelas-terbit')->firstOrFail();

        Queue::assertPushed(
            GrantCourseAccessForCourse::class,
            fn (GrantCourseAccessForCourse $job): bool => (int) (new ReflectionProperty($job, 'courseId'))
                ->getValue($job) === $course->id,
        );
    }

    // --- Kelas yang dibuka --------------------------------------------------

    #[Test]
    public function kelas_terbit_pada_skema_yang_sama_dibuka(): void
    {
        $scheme = TrainingScheme::factory()->create();
        $course = Course::factory()->create(['training_scheme_id' => $scheme->id]);
        $enrollment = $this->enrollmentOn($scheme);

        $this->assertSame(1, $this->runGrant($enrollment));

        $this->assertDatabaseHas('course_enrollments', [
            'course_id' => $course->id,
            'user_id' => $enrollment->user_id,
            'enrollment_id' => $enrollment->id,
            'progress_percent' => 0,
        ]);
    }

    #[Test]
    public function kelas_yang_belum_terbit_tidak_dibuka(): void
    {
        $scheme = TrainingScheme::factory()->create();
        Course::factory()->unpublished()->create(['training_scheme_id' => $scheme->id]);

        $this->assertSame(0, $this->runGrant($this->enrollmentOn($scheme)));
    }

    #[Test]
    public function kelas_pada_skema_lain_tidak_ikut_dibuka(): void
    {
        $scheme = TrainingScheme::factory()->create();
        Course::factory()->create(['training_scheme_id' => TrainingScheme::factory()->create()->id]);

        $this->assertSame(0, $this->runGrant($this->enrollmentOn($scheme)));
    }

    /**
     * Kelas berbayar langsung punya jalur aksesnya sendiri — lewat tagihan,
     * bukan lewat verifikasi pendaftaran batch.
     */
    #[Test]
    public function kelas_berbayar_langsung_tidak_dibuka_oleh_verifikasi(): void
    {
        $scheme = TrainingScheme::factory()->create();
        Course::factory()->create([
            'training_scheme_id' => $scheme->id,
            'access_type' => CourseAccessType::Purchasable,
            'price' => 500_000,
        ]);

        $this->assertSame(0, $this->runGrant($this->enrollmentOn($scheme)));
    }

    /**
     * Kelas gratis terbuka bagi siapa pun, jadi barisnya dibuat saat peserta
     * benar-benar mulai belajar — bukan ditebar ke setiap yang terverifikasi.
     */
    #[Test]
    public function kelas_gratis_tidak_ikut_dibuka_oleh_verifikasi(): void
    {
        $scheme = TrainingScheme::factory()->create();
        Course::factory()->free()->create(['training_scheme_id' => $scheme->id]);

        $this->assertSame(0, $this->runGrant($this->enrollmentOn($scheme)));
    }

    // --- Pengulangan --------------------------------------------------------

    /**
     * Antrean mengulang pekerjaan yang gagal, dan staf dapat memverifikasi
     * ulang. Keduanya tidak boleh menggandakan akses maupun menghapus
     * progres yang sudah berjalan.
     */
    #[Test]
    public function menjalankan_ulang_tidak_menggandakan_akses_atau_menggeser_progres(): void
    {
        $scheme = TrainingScheme::factory()->create();
        $course = Course::factory()->create(['training_scheme_id' => $scheme->id]);
        $enrollment = $this->enrollmentOn($scheme);

        $this->runGrant($enrollment);

        CourseEnrollment::query()->update(['progress_percent' => 40, 'access_expires_at' => null]);

        $this->assertSame(0, $this->runGrant($enrollment));

        $this->assertSame(1, CourseEnrollment::count());
        $this->assertSame(40, CourseEnrollment::firstOrFail()->progress_percent);
        $this->assertNotNull($course->fresh());
    }

    #[Test]
    public function masa_akses_dihitung_dari_access_duration_days(): void
    {
        $scheme = TrainingScheme::factory()->create();
        Course::factory()->create([
            'training_scheme_id' => $scheme->id,
            'access_duration_days' => 30,
        ]);

        $this->runGrant($this->enrollmentOn($scheme));

        $akses = CourseEnrollment::firstOrFail();

        $this->assertNotNull($akses->access_expires_at);
        $this->assertSame(30, (int) round(now()->diffInDays($akses->access_expires_at, false)));
    }

    #[Test]
    public function pendaftaran_tanpa_skema_tidak_membuka_apa_pun(): void
    {
        $enrollment = Enrollment::factory()->create();
        Course::factory()->create(['training_scheme_id' => null]);

        $this->assertSame(0, $this->runGrant($enrollment));
    }
}
