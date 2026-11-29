<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Tests\Feature;

use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Jobs\SendBatchStartReminders;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Contracts\OperationalMail;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Scheduling\Models\Batch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pengingat jadwal batch menjelang pelatihan dimulai.
 */
class BatchStartReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function sendReminders(): int
    {
        return (new SendBatchStartReminders)->handle(app(OperationalMail::class));
    }

    private function enrollmentStartingIn(
        int $days,
        EnrollmentStatus $status = EnrollmentStatus::Verified,
    ): Enrollment {
        $batch = Batch::factory()->create([
            'start_date' => now()->addDays($days)->toDateString(),
            'end_date' => now()->addDays($days + 2)->toDateString(),
        ]);

        return Enrollment::factory()->for($batch)->create(['status' => $status]);
    }

    #[Test]
    public function peserta_diingatkan_menjelang_pelatihannya_dimulai(): void
    {
        $enrollment = $this->enrollmentStartingIn(2);

        $this->assertSame(1, $this->sendReminders());
        $this->assertNotNull($enrollment->fresh()?->batch_reminder_sent_at);
    }

    #[Test]
    public function pengingat_hanya_dikirim_sekali_per_pendaftaran(): void
    {
        $this->enrollmentStartingIn(2);

        $this->assertSame(1, $this->sendReminders());
        $this->assertSame(0, $this->sendReminders());
    }

    #[Test]
    public function batch_yang_masih_jauh_belum_diingatkan(): void
    {
        $enrollment = $this->enrollmentStartingIn(10);

        $this->assertSame(0, $this->sendReminders());
        $this->assertNull($enrollment->fresh()?->batch_reminder_sent_at);
    }

    #[Test]
    public function batch_yang_sudah_berlalu_tidak_diingatkan(): void
    {
        $this->enrollmentStartingIn(-2);

        $this->assertSame(0, $this->sendReminders());
    }

    /**
     * Peserta yang berkasnya belum lengkap atau belum membayar punya urusan
     * lebih mendesak; pengingat jadwal justru menyesatkan karena kursinya
     * belum tentu jadi miliknya.
     */
    #[Test]
    public function pendaftaran_yang_belum_terverifikasi_tidak_diingatkan(): void
    {
        $this->enrollmentStartingIn(2, EnrollmentStatus::PendingPayment);
        $this->enrollmentStartingIn(2, EnrollmentStatus::PendingDocuments);

        $this->assertSame(0, $this->sendReminders());
    }

    #[Test]
    public function pendaftaran_yang_dibatalkan_tidak_diingatkan(): void
    {
        $this->enrollmentStartingIn(2, EnrollmentStatus::Cancelled);

        $this->assertSame(0, $this->sendReminders());
    }

    #[Test]
    public function pendaftaran_yang_sedang_berjalan_tetap_diingatkan(): void
    {
        $this->enrollmentStartingIn(1, EnrollmentStatus::Active);

        $this->assertSame(1, $this->sendReminders());
    }
}
