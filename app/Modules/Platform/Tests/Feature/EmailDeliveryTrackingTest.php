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
use App\Modules\Platform\Http\Controllers\Webhook\KirimEmailWebhookController;
use App\Modules\Platform\Models\EmailMessage;
use App\Modules\Platform\Models\WebhookEvent;
use App\Modules\Platform\Services\Kirim\EmailWebhookRegistrar;
use App\Modules\Platform\Services\Kirim\KirimClient;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pelacakan status email lewat webhook kirim.id.
 *
 * Sumber: https://panduan.kirim.id/email/developer/webhook
 */
class EmailDeliveryTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'whsec-uji-akademi-kita';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    /**
     * kirim.id menolak URL webhook yang bukan https, sehingga pengujian
     * pendaftaran harus menentukan skemanya sendiri. Menumpang APP_URL
     * membuat hasilnya bergantung pada .env tiap mesin — hijau di lokal,
     * merah di CI.
     */
    private function serveOverHttps(): void
    {
        URL::forceRootUrl('https://academykita.co.id');
        URL::forceScheme('https');
    }

    private function enableWebhook(): void
    {
        app(SettingStore::class)->set(KirimEmailWebhookController::SECRET_SETTING, self::SECRET);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: string}
     */
    private function signed(array $payload, string $secret = self::SECRET): array
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        return [$body, hash_hmac('sha256', $body, $secret)];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return TestResponse<JsonResponse>
     */
    private function send(array $payload, ?string $signature = null): TestResponse
    {
        [$body, $valid] = $this->signed($payload);

        return $this->call('POST', '/webhook/kirim/email', [], [], [], [
            'HTTP_X_KIRIM_SIGNATURE' => $signature ?? $valid,
            'CONTENT_TYPE' => 'application/json',
        ], $body);
    }

    private function queuedMessage(string $messageId = 'msg_abc123'): EmailMessage
    {
        return EmailMessage::create([
            'message_id' => $messageId,
            'to' => 'peserta@contoh.test',
            'subject' => 'Pendaftaran diterima',
            'purpose' => 'enrollment.created',
            'status' => EmailStatus::Queued,
        ]);
    }

    // --- Verifikasi tanda tangan -----------------------------------------

    #[Test]
    public function webhook_menolak_tanda_tangan_yang_salah(): void
    {
        $this->enableWebhook();
        $message = $this->queuedMessage();

        $this->send([
            'event' => 'delivered',
            'message_id' => $message->message_id,
            'occurred_at' => '2026-11-29T01:00:00Z',
        ], signature: 'tanda-tangan-palsu')->assertStatus(401);

        $this->assertSame('rejected_invalid', WebhookEvent::sole()->status);
        $this->assertSame(EmailStatus::Queued, $message->fresh()?->status);
    }

    /**
     * Penolakan harus terdengar, bukan hanya tercatat.
     *
     * Satu baris `rejected_invalid` di tabel yang tak pernah dibuka
     * siapa pun bukan pemberitahuan. Rahasia yang basi pernah membuat
     * seluruh peristiwa pengiriman ditolak berjam-jam tanpa satu pun
     * baris log, dan status email membeku tanpa ada yang tahu.
     */
    #[Test]
    public function penolakan_tanda_tangan_dicatat_di_log(): void
    {
        $this->enableWebhook();
        Log::spy();

        $this->send([
            'event' => 'delivered',
            'message_id' => 'msg_abc123',
        ], signature: 'tanda-tangan-palsu')->assertStatus(401);

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $pesan, array $konteks): bool => str_contains($pesan, 'tanda tangan')
                && $konteks['provider'] === 'kirim-email'
                && $konteks['penolakan_beruntun'] === 1)
            ->once();
    }

    /**
     * Angka beruntunnya yang mengubah keluhan menjadi diagnosis: satu
     * penolakan adalah derau, deretan penolakan tanpa satu pun yang
     * lolos hanya berarti rahasianya basi.
     */
    #[Test]
    public function penolakan_beruntun_dihitung_sejak_peristiwa_terakhir_yang_lolos(): void
    {
        $this->enableWebhook();
        $message = $this->queuedMessage();

        // Satu penolakan LAMA, lalu satu peristiwa sah. Penolakan lama
        // inilah yang membuktikan hitungannya benar-benar dimulai ulang
        // dan bukan sekadar mencacah seluruh penolakan yang pernah ada:
        // tanpa pengaturan ulang, yang tercatat nanti 4, bukan 3.
        $this->send([
            'event' => 'delivered',
            'message_id' => 'msg_lama',
        ], signature: 'tanda-tangan-palsu')->assertStatus(401);

        $this->send([
            'event' => 'delivered',
            'message_id' => $message->message_id,
            'occurred_at' => '2026-11-29T01:00:00Z',
        ])->assertOk();

        $tercatat = [];
        Log::shouldReceive('warning')->andReturnUsing(
            function (string $pesan, array $konteks) use (&$tercatat): void {
                $tercatat[] = $konteks;
            },
        );

        foreach ([1, 2, 3] as $keberapa) {
            $this->send([
                'event' => 'delivered',
                'message_id' => 'msg_lain_'.$keberapa,
            ], signature: 'tanda-tangan-palsu')->assertStatus(401);
        }

        /*
         * Seluruh urutannya diperiksa, bukan angka terakhirnya saja.
         * Tanpa pengaturan ulang urutannya menjadi 2-3-4, yang tetap
         * memuat angka 3 — memeriksa satu angka saja tidak membuktikan
         * apa pun.
         */
        $this->assertSame([1, 2, 3], array_column($tercatat, 'penolakan_beruntun'));
        $this->assertStringContainsString('basi', (string) $tercatat[2]['dugaan']);
        $this->assertStringNotContainsString('basi', (string) $tercatat[0]['dugaan']);
    }

    #[Test]
    public function webhook_menolak_tanda_tangan_dari_secret_lain(): void
    {
        $this->enableWebhook();

        [, $signatureLain] = $this->signed(
            ['event' => 'delivered', 'message_id' => 'msg_abc123'],
            'secret-yang-berbeda',
        );

        $this->send([
            'event' => 'delivered',
            'message_id' => 'msg_abc123',
        ], signature: $signatureLain)->assertStatus(401);
    }

    #[Test]
    public function webhook_menolak_bila_secret_belum_diatur(): void
    {
        $this->send([
            'event' => 'delivered',
            'message_id' => 'msg_abc123',
        ])->assertStatus(503);

        $this->assertSame(0, WebhookEvent::count());
    }

    // --- Pembaruan status -------------------------------------------------

    #[Test]
    public function peristiwa_delivered_menandai_email_terkirim(): void
    {
        $this->enableWebhook();
        $message = $this->queuedMessage();

        $this->send([
            'event' => 'delivered',
            'message_id' => $message->message_id,
            'occurred_at' => '2026-11-29T01:02:03Z',
            'to' => 'peserta@contoh.test',
            'channel' => 'api',
        ])->assertOk();

        $message->refresh();

        $this->assertSame(EmailStatus::Delivered, $message->status);
        $this->assertSame('2026-11-29 08:02:03', $message->delivered_at?->toDateTimeString());
    }

    #[Test]
    public function peristiwa_bounce_menyimpan_alasannya(): void
    {
        $this->enableWebhook();
        $message = $this->queuedMessage();

        $this->send([
            'event' => 'bounce',
            'message_id' => $message->message_id,
            'occurred_at' => '2026-11-29T01:05:00Z',
            'reason' => '550 5.1.1 recipient address does not exist',
        ])->assertOk();

        $message->refresh();

        $this->assertSame(EmailStatus::Bounced, $message->status);
        $this->assertStringContainsString('550 5.1.1', (string) $message->bounce_reason);
        $this->assertTrue($message->status->needsAttention());
    }

    #[Test]
    public function peristiwa_complaint_menandai_laporan_spam(): void
    {
        $this->enableWebhook();
        $message = $this->queuedMessage();

        $this->send([
            'event' => 'complaint',
            'message_id' => $message->message_id,
            'occurred_at' => '2026-11-29T01:06:00Z',
        ])->assertOk();

        $this->assertSame(EmailStatus::Complained, $message->fresh()?->status);
    }

    /**
     * Dokumentasi menyatakan peristiwa dapat tiba tidak berurutan. Pantulan
     * yang sudah tercatat tidak boleh tertimpa oleh "delivered" yang datang
     * terlambat — staf akan mengira email sampai padahal tidak.
     */
    #[Test]
    public function delivered_yang_datang_terlambat_tidak_menimpa_pantulan(): void
    {
        $this->enableWebhook();
        $message = $this->queuedMessage();

        $this->send([
            'event' => 'bounce',
            'message_id' => $message->message_id,
            'occurred_at' => '2026-11-29T01:05:00Z',
            'reason' => 'mailbox unavailable',
        ])->assertOk();

        $this->send([
            'event' => 'delivered',
            'message_id' => $message->message_id,
            'occurred_at' => '2026-11-29T01:04:00Z',
        ])->assertOk();

        $this->assertSame(EmailStatus::Bounced, $message->fresh()?->status);
    }

    #[Test]
    public function field_yang_tidak_dikenal_diabaikan(): void
    {
        $this->enableWebhook();
        $message = $this->queuedMessage();

        $this->send([
            'event' => 'delivered',
            'message_id' => $message->message_id,
            'occurred_at' => '2026-11-29T01:02:03Z',
            'campaign_id' => 99,
            'metadata' => ['apa_pun' => true],
            'field_masa_depan' => 'nilai',
        ])->assertOk();

        $this->assertSame(EmailStatus::Delivered, $message->fresh()?->status);
    }

    #[Test]
    public function peristiwa_untuk_email_tak_dikenal_tetap_dicatat(): void
    {
        $this->enableWebhook();

        $this->send([
            'event' => 'delivered',
            'message_id' => 'msg_dari_dashboard',
            'occurred_at' => '2026-11-29T01:02:03Z',
        ])->assertOk();

        $this->assertSame('processed', WebhookEvent::sole()->status);
        $this->assertSame(0, EmailMessage::count());
    }

    #[Test]
    public function payload_tanpa_message_id_ditolak(): void
    {
        $this->enableWebhook();

        $this->send(['event' => 'delivered'])->assertStatus(422);
    }

    // --- Deduplikasi -------------------------------------------------------

    #[Test]
    public function pengiriman_ulang_peristiwa_yang_sama_diabaikan(): void
    {
        $this->enableWebhook();
        $message = $this->queuedMessage();

        $payload = [
            'event' => 'bounce',
            'message_id' => $message->message_id,
            'occurred_at' => '2026-11-29T01:05:00Z',
            'reason' => 'mailbox unavailable',
        ];

        $this->send($payload)->assertOk();
        $this->send($payload)->assertOk();
        $this->send($payload)->assertOk();

        $this->assertSame(1, WebhookEvent::where('status', 'processed')->count());
    }

    /**
     * Kunci dedup memakai message_id + event + occurred_at, sehingga dua
     * peristiwa berbeda untuk satu email tetap keduanya diproses.
     */
    #[Test]
    public function peristiwa_berbeda_untuk_email_yang_sama_tetap_diproses(): void
    {
        $this->enableWebhook();
        $message = $this->queuedMessage();

        $this->send([
            'event' => 'delivered',
            'message_id' => $message->message_id,
            'occurred_at' => '2026-11-29T01:02:03Z',
        ])->assertOk();

        $this->send([
            'event' => 'complaint',
            'message_id' => $message->message_id,
            'occurred_at' => '2026-11-29T02:00:00Z',
        ])->assertOk();

        $this->assertSame(2, WebhookEvent::where('status', 'processed')->count());
        $this->assertSame(EmailStatus::Complained, $message->fresh()?->status);
    }

    // --- Pendaftaran webhook dari halaman Integrasi ------------------------

    #[Test]
    public function owner_mendaftarkan_webhook_dan_secret_tersimpan_terenkripsi(): void
    {
        $this->serveOverHttps();
        app(SettingStore::class)->set(KirimClient::API_KEY_SETTING, 'api_kirim'.str_repeat('a', 32));

        Http::fake([
            'api.kirim.id/v1/webhooks' => Http::response([
                'id' => 'wh_123',
                'url' => 'https://academykita.co.id/webhook/kirim/email',
                'secret' => 'whsec-dari-kirim-id-sekali-tampil',
            ], 201),
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.integrations.webhook.register'))
            ->assertRedirect();

        $this->assertTrue(app(EmailWebhookRegistrar::class)->isRegistered());
        $this->assertSame('wh_123', app(EmailWebhookRegistrar::class)->webhookId());

        $raw = DB::table('settings')
            ->where('key', KirimEmailWebhookController::SECRET_SETTING)
            ->value('value');

        $this->assertIsString($raw);
        $this->assertStringNotContainsString('whsec-dari-kirim-id', $raw);

        // Secret yang tersimpan harus benar-benar dipakai memverifikasi.
        $message = $this->queuedMessage();

        [$body, $signature] = $this->signed([
            'event' => 'delivered',
            'message_id' => $message->message_id,
            'occurred_at' => '2026-11-29T01:02:03Z',
        ], 'whsec-dari-kirim-id-sekali-tampil');

        $this->call('POST', '/webhook/kirim/email', [], [], [], [
            'HTTP_X_KIRIM_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertOk();

        $this->assertSame(EmailStatus::Delivered, $message->fresh()?->status);
    }

    /**
     * Mendaftar ulang adalah satu-satunya cara memulihkan rahasia yang
     * basi. Kalau pendaftaran lama ditinggalkan hidup, webhook lama
     * terus mengirim ke URL yang sama dan terus ditolak — peringatan
     * kerusakan berubah menjadi derau abadi.
     */
    #[Test]
    public function mendaftar_ulang_menghapus_pendaftaran_yang_lama(): void
    {
        $this->serveOverHttps();

        app(SettingStore::class)->set(KirimClient::API_KEY_SETTING, 'kunci-uji');
        app(SettingStore::class)->set(EmailWebhookRegistrar::ID_SETTING, 'wh_lama');

        Http::fake([
            'api.kirim.id/v1/webhooks/wh_lama' => Http::response(['deleted' => true]),
            'api.kirim.id/v1/webhooks' => Http::response([
                'id' => 'wh_baru',
                'secret' => 'whsec-baru',
            ], 201),
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.integrations.webhook.register'))
            ->assertRedirect();

        Http::assertSent(fn ($request): bool => $request->method() === 'DELETE'
            && str_contains($request->url(), '/webhooks/wh_lama'));

        $this->assertSame('wh_baru', app(EmailWebhookRegistrar::class)->webhookId());
    }

    #[Test]
    public function pendaftaran_hanya_berlangganan_peristiwa_yang_kita_olah(): void
    {
        $this->serveOverHttps();
        app(SettingStore::class)->set(KirimClient::API_KEY_SETTING, 'api_kirim'.str_repeat('a', 32));

        Http::fake([
            'api.kirim.id/v1/webhooks' => Http::response(['id' => 'wh_1', 'secret' => 'rahasia'], 201),
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.integrations.webhook.register'));

        // open/click tidak pernah dikirim untuk email transactional.
        Http::assertSent(
            fn ($request): bool => $request['event_types'] === ['delivered', 'bounce', 'complaint'],
        );
    }

    /**
     * kirim.id menolak URL yang bukan https. Menyadarinya lebih awal jauh
     * lebih baik daripada menunggu galat 422 dari layanannya.
     */
    #[Test]
    public function pendaftaran_ditolak_bila_situs_belum_memakai_https(): void
    {
        URL::forceRootUrl('http://localhost');
        URL::forceScheme('http');

        app(SettingStore::class)->set(KirimClient::API_KEY_SETTING, 'api_kirim'.str_repeat('a', 32));

        Http::fake();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.integrations.webhook.register'))
            ->assertSessionHasErrors('webhook');

        Http::assertNothingSent();
    }

    #[Test]
    public function pendaftaran_tanpa_kunci_api_ditolak_tanpa_memanggil_layanan_luar(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.integrations.webhook.register'))
            ->assertSessionHasErrors('webhook');

        Http::assertNothingSent();
    }

    #[Test]
    public function staf_tidak_dapat_mendaftarkan_webhook(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.integrations.webhook.register'))
            ->assertForbidden();
    }
}
