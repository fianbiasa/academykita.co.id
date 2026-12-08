<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Tests\Feature;

use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Undangan grup WhatsApp angkatan sampai ke peserta yang sudah lunas.
 *
 * Dititipkan pada kabar lunas sebab itulah satu-satunya pesan yang pasti
 * dibaca peserta tepat setelah membayar, dan diulang di halaman
 * pendaftarannya sebagai jaring bagi pesan yang terhapus.
 */
class GrupWhatsAppAngkatanTest extends TestCase
{
    use RefreshDatabase;

    private const TAUTAN = 'https://chat.whatsapp.com/KmAcK3mi4Y';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function pendaftaran(?string $tautan, EnrollmentStatus $status): Enrollment
    {
        return Enrollment::factory()->create([
            'batch_id' => Batch::factory()->create(['whatsapp_group_url' => $tautan]),
            'user_id' => User::factory()->participant()->create(['phone' => '6281234567890']),
            'status' => $status,
        ]);
    }

    private function lunasi(Enrollment $pendaftaran): void
    {
        PaymentSucceeded::dispatch(
            Payment::factory()
                ->forPayable($pendaftaran)
                ->paid()
                ->create(['user_id' => $pendaftaran->user_id]),
        );
    }

    #[Test]
    public function kabar_lunas_memuat_tautan_grup_angkatannya(): void
    {
        Queue::fake();

        $this->lunasi($this->pendaftaran(self::TAUTAN, EnrollmentStatus::PendingPayment));

        Queue::assertPushed(
            SendWhatsApp::class,
            fn (SendWhatsApp $job): bool => str_contains($job->text, self::TAUTAN),
        );
    }

    /**
     * Grupnya tidak selalu sudah dibuat saat batch dijadwalkan. Kabar
     * lunasnya tetap harus terkirim utuh, tanpa paragraf menggantung.
     */
    #[Test]
    public function batch_tanpa_grup_tetap_mengirim_kabar_lunas(): void
    {
        Queue::fake();

        $pendaftaran = $this->pendaftaran(null, EnrollmentStatus::PendingPayment);

        $this->lunasi($pendaftaran);

        Queue::assertPushed(
            SendWhatsApp::class,
            fn (SendWhatsApp $job): bool => str_contains($job->text, 'sudah kami terima')
                && ! str_contains($job->text, 'chat.whatsapp.com')
                && ! str_contains($job->text, 'Gabung grup'),
        );
    }

    #[Test]
    public function halaman_pendaftaran_peserta_lunas_menampilkan_tautan_grup(): void
    {
        $pendaftaran = $this->pendaftaran(self::TAUTAN, EnrollmentStatus::Paid);

        $this->actingAs($pendaftaran->participant)
            ->get(route('peserta.enrollments.show', $pendaftaran))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('participant/enrollments/show')
                ->where('enrollment.batch.whatsappGroupUrl', self::TAUTAN));
    }

    /**
     * Grup angkatan memuat tautan meeting, bahan ajar, dan pengumuman
     * panitia. Mengirim tautannya ke peserta yang belum membayar berarti
     * siapa pun yang membuka respons Inertia dapat masuk tanpa bayar.
     */
    #[Test]
    public function peserta_yang_belum_membayar_tidak_menerima_tautan_grup(): void
    {
        $pendaftaran = $this->pendaftaran(self::TAUTAN, EnrollmentStatus::PendingPayment);

        $this->actingAs($pendaftaran->participant)
            ->get(route('peserta.enrollments.show', $pendaftaran))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('enrollment.batch.whatsappGroupUrl', null));
    }

    /**
     * Pendaftaran yang dibatalkan melepaskan kursinya — dan kehilangan
     * jalan masuk ke grup angkatannya bersama kursi itu.
     */
    #[Test]
    public function pendaftaran_yang_dibatalkan_kehilangan_tautan_grupnya(): void
    {
        $pendaftaran = $this->pendaftaran(self::TAUTAN, EnrollmentStatus::Cancelled);

        $this->actingAs($pendaftaran->participant)
            ->get(route('peserta.enrollments.show', $pendaftaran))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('enrollment.batch.whatsappGroupUrl', null));
    }
}
