<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Tests\Feature;

use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Jobs\SendWhatsAppBatchReminders;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pengingat H-1 lewat WhatsApp.
 *
 * Melengkapi pengingat email H-3, bukan menggantikannya. Penandanya pun
 * terpisah: satu penanda untuk keduanya berarti yang pertama terkirim
 * membungkam yang kedua.
 */
class PengingatWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        Queue::fake();
    }

    private function pendaftaran(int $mulaiDalamHari, array $ganti = []): Enrollment
    {
        $batch = Batch::factory()->create([
            'start_date' => today()->addDays($mulaiDalamHari),
            'end_date' => today()->addDays($mulaiDalamHari + 3),
        ]);

        return Enrollment::factory()->for($batch)->create(array_merge([
            'status' => EnrollmentStatus::Verified,
        ], $ganti));
    }

    private function jalankan(): int
    {
        return app()->call([new SendWhatsAppBatchReminders, 'handle']);
    }

    #[Test]
    public function pelatihan_besok_mengirim_pengingat(): void
    {
        $enrollment = $this->pendaftaran(1);

        $this->assertSame(1, $this->jalankan());

        Queue::assertPushed(
            SendWhatsApp::class,
            fn (SendWhatsApp $job): bool => $job->purpose === 'batch.reminder'
                && $job->idempotencyKey === "batch-reminder-{$enrollment->id}"
                && str_contains($job->text, 'BESOK'),
        );
    }

    /**
     * Pelatihan yang masih tiga hari lagi adalah urusan pengingat email,
     * bukan pengingat terakhir ini.
     */
    #[Test]
    public function pelatihan_tiga_hari_lagi_belum_diingatkan(): void
    {
        $this->pendaftaran(3);

        $this->assertSame(0, $this->jalankan());
        Queue::assertNotPushed(SendWhatsApp::class);
    }

    #[Test]
    public function penjadwal_yang_berdetak_lagi_tidak_mengirim_dua_kali(): void
    {
        $this->pendaftaran(1);

        $this->jalankan();
        $this->jalankan();
        $this->jalankan();

        Queue::assertPushed(SendWhatsApp::class, 1);
    }

    /**
     * Pagar yang sebenarnya. Penandanya terpisah dari pengingat email;
     * kalau menumpang kolom yang sama, pendaftaran yang sudah menerima
     * email H-3 tidak akan pernah menerima WhatsApp H-1.
     */
    #[Test]
    public function pendaftaran_yang_sudah_menerima_email_tetap_menerima_whatsapp(): void
    {
        $enrollment = $this->pendaftaran(1);
        $enrollment->forceFill(['batch_reminder_sent_at' => now()->subDays(2)])->save();

        $this->assertSame(1, $this->jalankan());
    }

    /**
     * Peserta tanpa nomor dilewati TANPA ditandai. Kalau penandanya ikut
     * ditulis, ia tidak akan pernah menerima pengingat apa pun setelah
     * nomornya terisi.
     */
    #[Test]
    public function peserta_tanpa_nomor_dilewati_tanpa_ditandai(): void
    {
        $tanpaNomor = User::factory()->role(UserRole::Participant)->create(['phone' => null]);
        $enrollment = $this->pendaftaran(1, ['user_id' => $tanpaNomor->id]);

        $this->assertSame(0, $this->jalankan());
        $this->assertNull($enrollment->refresh()->wa_reminder_sent_at);
    }

    /**
     * Pendaftaran yang dibatalkan tidak boleh diingatkan.
     */
    #[Test]
    public function pendaftaran_yang_dibatalkan_tidak_diingatkan(): void
    {
        $this->pendaftaran(1, ['status' => EnrollmentStatus::Cancelled]);

        $this->assertSame(0, $this->jalankan());
    }

    #[Test]
    public function pelatihan_yang_sudah_lewat_tidak_diingatkan(): void
    {
        $this->pendaftaran(-2);

        $this->assertSame(0, $this->jalankan());
    }
}
