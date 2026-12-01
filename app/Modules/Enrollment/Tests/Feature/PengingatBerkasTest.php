<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Tests\Feature;

use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Jobs\SendDocumentReminders;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pengingat berkas bagi peserta yang sudah membayar.
 *
 * Berkas kini dikumpulkan setelah pembayaran, dan risikonya pindah ke
 * belakang: ada yang sudah membayar lalu lupa mengunggah. Yang dijaga di
 * sini bukan hanya bahwa pengingatnya terkirim, melainkan bahwa ia
 * BERHENTI — pada yang berkasnya sudah lengkap, dan setelah dua kali.
 */
class PengingatBerkasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        Queue::fake();
    }

    private function lunasTanpaBerkas(int $umurHari = 3): Enrollment
    {
        $enrollment = Enrollment::factory()->create([
            'status' => EnrollmentStatus::Paid,
            'user_id' => User::factory()->participant()->create([
                'phone' => '6281234567890',
            ])->id,
        ]);

        $enrollment->forceFill([
            'updated_at' => now()->subDays($umurHari),
        ])->saveQuietly();

        return $enrollment->fresh();
    }

    private function lengkapiBerkas(Enrollment $enrollment): void
    {
        foreach (DocumentType::required() as $jenis) {
            EnrollmentDocument::factory()->create([
                'enrollment_id' => $enrollment->id,
                'type' => $jenis,
            ]);
        }
    }

    #[Test]
    public function peserta_yang_lunas_tanpa_berkas_diingatkan(): void
    {
        $enrollment = $this->lunasTanpaBerkas();

        $this->assertSame(1, (new SendDocumentReminders)->handle());

        Queue::assertPushed(
            SendWhatsApp::class,
            fn (SendWhatsApp $job): bool => $job->to === '6281234567890',
        );
        $this->assertSame(1, $enrollment->fresh()?->doc_reminder_count);
    }

    /**
     * Pagar yang sebenarnya: pengingat yang terus berbunyi untuk orang
     * yang sudah menurut adalah gangguan, bukan bantuan.
     */
    #[Test]
    public function yang_berkasnya_sudah_lengkap_tidak_diingatkan(): void
    {
        $enrollment = $this->lunasTanpaBerkas();
        $this->lengkapiBerkas($enrollment);

        $this->assertSame(0, (new SendDocumentReminders)->handle());

        Queue::assertNothingPushed();
    }

    /**
     * Peserta yang baru saja membayar sering masih memindai berkasnya.
     */
    #[Test]
    public function yang_baru_saja_lunas_dibiarkan_dulu(): void
    {
        $this->lunasTanpaBerkas(umurHari: 1);

        $this->assertSame(0, (new SendDocumentReminders)->handle());

        Queue::assertNothingPushed();
    }

    #[Test]
    public function pengingat_kedua_menunggu_jedanya(): void
    {
        $enrollment = $this->lunasTanpaBerkas();
        (new SendDocumentReminders)->handle();

        // Keesokan harinya: belum waktunya mengulang.
        $this->travel(1)->days();
        $this->assertSame(0, (new SendDocumentReminders)->handle());

        $this->travel(SendDocumentReminders::JEDA_ULANG_HARI)->days();
        $this->assertSame(1, (new SendDocumentReminders)->handle());

        $this->assertSame(2, $enrollment->fresh()?->doc_reminder_count);
    }

    /**
     * Yang ketiga tidak menolong siapa pun — yang belum mengunggah setelah
     * dua kali butuh dihubungi staf, bukan dikirimi pesan yang sama lagi.
     */
    #[Test]
    public function berhenti_setelah_dua_kali(): void
    {
        $enrollment = $this->lunasTanpaBerkas();

        for ($i = 0; $i < 4; $i++) {
            (new SendDocumentReminders)->handle();
            $this->travel(SendDocumentReminders::JEDA_ULANG_HARI + 1)->days();
        }

        $this->assertSame(
            SendDocumentReminders::MAKS_PENGINGAT,
            $enrollment->fresh()?->doc_reminder_count,
        );
        Queue::assertPushed(SendWhatsApp::class, SendDocumentReminders::MAKS_PENGINGAT);
    }

    #[Test]
    public function peserta_tanpa_nomor_dilewati_tanpa_ditandai(): void
    {
        $enrollment = $this->lunasTanpaBerkas();
        $enrollment->participant->forceFill(['phone' => null])->save();

        $this->assertSame(0, (new SendDocumentReminders)->handle());

        // Penandanya TIDAK ikut ditulis: kalau ditandai sekarang, ia tidak
        // akan pernah diingatkan setelah nomornya terisi.
        $this->assertSame(0, $enrollment->fresh()?->doc_reminder_count);
    }

    #[Test]
    public function yang_belum_lunas_tidak_diingatkan(): void
    {
        $enrollment = $this->lunasTanpaBerkas();
        $enrollment->forceFill(['status' => EnrollmentStatus::PendingPayment])->saveQuietly();

        $this->assertSame(0, (new SendDocumentReminders)->handle());

        Queue::assertNothingPushed();
    }
}
