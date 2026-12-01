<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Platform\Jobs\SendKirimEmail;
use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Email verifikasi dan reset kata sandi berjalan lewat kirim.id.
 *
 * Keduanya dibangkitkan Laravel dan Fortify, dan secara bawaan dikirim
 * lewat mailer di config/mail.php — yang di produksi bernilai `log`.
 * Suratnya ditulis ke berkas log dan tidak pernah sampai ke siapa pun,
 * tanpa satu pun galat yang terlihat. Itulah keadaan yang dijaga berkas
 * ini supaya tidak kembali.
 */
class EmailAutentikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Mail::fake();
    }

    /**
     * Pendaftaran peserta TIDAK lagi lewat email.
     *
     * Dulu tautan verifikasi dikirim ke inbox dan peserta harus keluar
     * dari alurnya untuk membukanya. Sekarang nomornya dibuktikan lewat
     * kode WhatsApp di halaman yang sama — dan itu tidak boleh diam-diam
     * berubah kembali menjadi email tanpa ada yang menyadarinya.
     */
    #[Test]
    public function pendaftaran_peserta_memakai_whatsapp_bukan_email(): void
    {
        $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.test',
            'phone' => '081234567890',
            'city' => 'Yogyakarta',
            'address' => 'Jl. Contoh No. 1',
        ])->assertSessionHasNoErrors();

        Queue::assertPushed(
            SendWhatsApp::class,
            fn (SendWhatsApp $job): bool => $job->to === '6281234567890',
        );

        Queue::assertNotPushed(SendKirimEmail::class);

        /*
         * Pagar sebenarnya. Mailer bawaan Laravel tidak boleh ikut
         * dipakai: di produksi ia hanya menulis ke berkas log.
         */
        Mail::assertNothingSent();
    }

    #[Test]
    public function kirim_ulang_verifikasi_juga_lewat_kirim_id(): void
    {
        $user = User::factory()->participant()->unverified()->create();

        $this->actingAs($user)->post(route('verification.send'));

        Queue::assertPushed(SendKirimEmail::class);
        Mail::assertNothingSent();
    }

    #[Test]
    public function lupa_kata_sandi_mengantre_email_lewat_kirim_id(): void
    {
        $user = User::factory()->participant()->create(['email' => 'rina@contoh.test']);

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors();

        Queue::assertPushed(
            SendKirimEmail::class,
            fn (SendKirimEmail $job): bool => $job->to === 'rina@contoh.test'
                && str_contains($job->subject, 'kata sandi'),
        );

        Mail::assertNothingSent();
    }

    /**
     * Isi suratnya harus memuat tautan yang benar-benar dapat ditekan.
     * Kirim.id menerima HTML jadi, bukan nama templat, sehingga kesalahan
     * di sini tidak akan tertangkap di mana pun selain di sini.
     */
    #[Test]
    public function surat_verifikasi_memuat_tautan_bertanda_tangan(): void
    {
        $user = User::factory()->participant()->unverified()->create();

        $user->sendEmailVerificationNotification();

        Queue::assertPushed(SendKirimEmail::class, function (SendKirimEmail $job) use ($user): bool {
            return str_contains($job->html, '/email/verify/'.$user->id)
                && str_contains($job->html, 'signature=')
                && str_contains($job->html, 'Verifikasi Email');
        });
    }

    #[Test]
    public function surat_reset_memuat_tautan_bertoken(): void
    {
        $user = User::factory()->participant()->create();

        $user->sendPasswordResetNotification('token-uji-123');

        Queue::assertPushed(
            SendKirimEmail::class,
            fn (SendKirimEmail $job): bool => str_contains($job->html, 'reset-password/token-uji-123'),
        );
    }
}
