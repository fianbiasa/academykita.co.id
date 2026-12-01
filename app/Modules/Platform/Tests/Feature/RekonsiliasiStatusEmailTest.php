<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Tests\Feature;

use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Enums\EmailStatus;
use App\Modules\Platform\Jobs\SyncEmailStatus;
use App\Modules\Platform\Models\EmailMessage;
use App\Modules\Platform\Services\Kirim\KirimClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Menyamakan status email dengan keadaan sebenarnya di kirim.id.
 *
 * Sumber: https://panduan.kirim.id/email/developer/kirim-email
 *   GET /v1/messages/{message_id} → status, failed_reason, events[]
 *
 * Pagar yang sebenarnya: catatan yang tertinggal HARUS memakai waktu
 * menurut kirim.id, bukan waktu kita menanyakannya. Rekonsiliasi berjalan
 * berjam-jam setelah kejadiannya.
 */
class RekonsiliasiStatusEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        app(SettingStore::class)->set(KirimClient::API_KEY_SETTING, 'kunci-uji');
    }

    /**
     * @param  array<string, mixed>  $jawaban
     */
    private function jawabKirim(array $jawaban): void
    {
        Http::fake(['api.kirim.id/v1/messages/*' => Http::response($jawaban)]);
    }

    /**
     * created_at tidak termasuk kolom yang boleh diisi massal, jadi umur
     * barisnya dipaksa setelah tersimpan — dan umur itulah yang menentukan
     * apakah rekonsiliasi menyentuhnya.
     */
    private function tertinggal(string $messageId = 'msg_abc123'): EmailMessage
    {
        $pesan = EmailMessage::create([
            'message_id' => $messageId,
            'to' => 'peserta@contoh.test',
            'subject' => 'Verifikasi alamat email Anda',
            'purpose' => 'auth.verify',
            'status' => EmailStatus::Queued,
        ]);

        $pesan->forceFill(['created_at' => now()->subHour()])->save();

        return $pesan;
    }

    #[Test]
    public function email_yang_ternyata_sudah_sampai_ditandai_terkirim(): void
    {
        $pesan = $this->tertinggal();

        $this->jawabKirim([
            'message_id' => 'msg_abc123',
            'status' => 'delivered',
            'events' => [
                ['type' => 'deferred', 'occurred_at' => '2026-12-01T04:54:04+00:00'],
                ['type' => 'delivered', 'occurred_at' => '2026-12-01T05:13:53+00:00'],
            ],
        ]);

        (new SyncEmailStatus)->handle(app(KirimClient::class));

        $pesan->refresh();

        $this->assertSame(EmailStatus::Delivered, $pesan->status);
        // 05:13:53 UTC adalah 12:13:53 WIB.
        $this->assertSame('2026-12-01 12:13:53', $pesan->delivered_at?->toDateTimeString());
    }

    /**
     * Pagar yang paling mudah hilang tanpa terasa: memakai now() tetap
     * membuat status benar, hanya waktunya yang bohong.
     */
    #[Test]
    public function waktunya_diambil_dari_kirim_id_bukan_saat_rekonsiliasi(): void
    {
        $this->travelTo(now()->setTime(23, 30));
        $pesan = $this->tertinggal();

        $this->jawabKirim([
            'status' => 'delivered',
            'events' => [['type' => 'delivered', 'occurred_at' => '2026-12-01T05:13:53+00:00']],
        ]);

        (new SyncEmailStatus)->handle(app(KirimClient::class));

        $this->assertNotSame(
            now()->toDateTimeString(),
            $pesan->refresh()->delivered_at?->toDateTimeString(),
        );
        $this->assertSame('2026-12-01 12:13:53', $pesan->delivered_at?->toDateTimeString());
    }

    #[Test]
    public function email_yang_memantul_menyimpan_alasannya(): void
    {
        $pesan = $this->tertinggal();

        $this->jawabKirim([
            'status' => 'bounced',
            'failed_reason' => 'Mailbox does not exist',
            'events' => [['type' => 'bounce', 'occurred_at' => '2026-12-01T05:00:00+00:00']],
        ]);

        (new SyncEmailStatus)->handle(app(KirimClient::class));

        $pesan->refresh();

        $this->assertSame(EmailStatus::Bounced, $pesan->status);
        $this->assertSame('Mailbox does not exist', $pesan->bounce_reason);
        $this->assertSame('2026-12-01 12:00:00', $pesan->bounced_at?->toDateTimeString());
    }

    /**
     * kirim.id belum selesai memprosesnya. Menebak status akhirnya di sini
     * sama saja mengarang.
     */
    #[Test]
    public function email_yang_masih_diproses_dibiarkan(): void
    {
        $pesan = $this->tertinggal();

        $this->jawabKirim(['status' => 'deferred', 'events' => []]);

        (new SyncEmailStatus)->handle(app(KirimClient::class));

        $this->assertSame(EmailStatus::Queued, $pesan->refresh()->status);
    }

    #[Test]
    public function email_yang_baru_dikirim_tidak_ditanyakan(): void
    {
        $baru = EmailMessage::create([
            'message_id' => 'msg_baru',
            'to' => 'peserta@contoh.test',
            'subject' => 'Baru saja',
            'purpose' => 'auth.verify',
            'status' => EmailStatus::Queued,
        ]);

        $baru->forceFill([
            'created_at' => now()->subMinutes(SyncEmailStatus::MIN_AGE_MINUTES - 1),
        ])->save();

        Http::fake();

        (new SyncEmailStatus)->handle(app(KirimClient::class));

        Http::assertNothingSent();
    }

    /**
     * Status akhir yang dicatat webhook lebih rinci daripada ringkasan
     * endpoint ini, dan tidak boleh ditimpa.
     */
    #[Test]
    public function email_yang_statusnya_sudah_final_tidak_ditanyakan_ulang(): void
    {
        $selesai = EmailMessage::create([
            'message_id' => 'msg_selesai',
            'to' => 'peserta@contoh.test',
            'subject' => 'Sudah selesai',
            'purpose' => 'auth.verify',
            'status' => EmailStatus::Bounced,
            'bounce_reason' => 'Alasan rinci dari webhook',
        ]);

        $selesai->forceFill(['created_at' => now()->subHour()])->save();

        Http::fake();

        (new SyncEmailStatus)->handle(app(KirimClient::class));

        Http::assertNothingSent();
    }

    /**
     * Satu email yang bermasalah tidak boleh menghentikan rekonsiliasi
     * email lain pada detak yang sama.
     */
    #[Test]
    public function satu_email_yang_galat_tidak_menghentikan_sisanya(): void
    {
        $gagal = $this->tertinggal('msg_galat');
        $berhasil = $this->tertinggal('msg_sehat');

        Http::fake([
            'api.kirim.id/v1/messages/msg_galat' => Http::response(['message' => 'Tidak ditemukan.'], 404),
            'api.kirim.id/v1/messages/msg_sehat' => Http::response([
                'status' => 'delivered',
                'events' => [['type' => 'delivered', 'occurred_at' => '2026-12-01T05:13:53+00:00']],
            ]),
        ]);

        (new SyncEmailStatus)->handle(app(KirimClient::class));

        $this->assertSame(EmailStatus::Queued, $gagal->refresh()->status);
        $this->assertSame(EmailStatus::Delivered, $berhasil->refresh()->status);
    }

    #[Test]
    public function tanpa_kunci_api_tidak_ada_yang_ditanyakan(): void
    {
        app(SettingStore::class)->set(KirimClient::API_KEY_SETTING, '');
        $this->tertinggal();

        Http::fake();

        (new SyncEmailStatus)->handle(app(KirimClient::class));

        Http::assertNothingSent();
    }
}
