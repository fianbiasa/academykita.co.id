<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Tests\Feature;

use App\Modules\Platform\Contracts\EmailSender;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Jobs\SendKirimEmail;
use App\Modules\Platform\Models\Setting;
use App\Modules\Platform\Models\WebhookEvent;
use App\Modules\Platform\Services\Kirim\KirimClient;
use App\Modules\Platform\Services\Kirim\KirimEmailSender;
use App\Modules\Platform\Services\Kirim\NullEmailSender;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class KirimIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function configure(): void
    {
        $settings = app(SettingStore::class);
        $settings->set(KirimClient::API_KEY_SETTING, 'api_kirim'.str_repeat('a', 32));
        $settings->set('integration.kirim.sending_domain_id', '1');
        $settings->set('integration.kirim.from_email', 'noreply@academykita.co.id');
    }

    // --- Keamanan penyimpanan kunci -------------------------------------

    #[Test]
    public function kunci_api_tersimpan_terenkripsi(): void
    {
        $this->configure();

        $raw = DB::table('settings')->where('key', KirimClient::API_KEY_SETTING)->value('value');

        $this->assertIsString($raw);
        $this->assertStringNotContainsString('api_kirim', $raw);
        $this->assertSame(
            'api_kirim'.str_repeat('a', 32),
            app(SettingStore::class)->get(KirimClient::API_KEY_SETTING),
        );
    }

    #[Test]
    public function kunci_api_tidak_pernah_masuk_cache_bersama(): void
    {
        $this->configure();

        // Memanaskan cache pengaturan umum.
        app(SettingStore::class)->get('company.name');

        $cached = implode(' ', DB::table('cache')->pluck('value')->all());

        $this->assertStringNotContainsString('api_kirim'.str_repeat('a', 32), $cached);
    }

    #[Test]
    public function nilai_rahasia_tidak_pernah_terserialisasi(): void
    {
        $this->configure();

        $setting = Setting::where('key', KirimClient::API_KEY_SETTING)->sole();

        $this->assertArrayNotHasKey('value', $setting->toArray());
    }

    // --- Perilaku tanpa konfigurasi -------------------------------------

    #[Test]
    public function tanpa_kunci_api_pengirim_kosong_yang_dipakai(): void
    {
        $this->assertInstanceOf(NullEmailSender::class, app(EmailSender::class));
    }

    #[Test]
    public function tanpa_kunci_api_tidak_ada_permintaan_ke_layanan_luar(): void
    {
        Http::fake();

        app(SendKirimEmail::class, [
            'to' => 'budi@contoh.test',
            'subject' => 'Uji',
            'html' => '<p>Uji</p>',
        ])->handle(app(EmailSender::class));

        Http::assertNothingSent();
    }

    #[Test]
    public function dengan_kunci_api_pengirim_kirim_yang_dipakai(): void
    {
        $this->configure();

        $this->assertInstanceOf(KirimEmailSender::class, app(EmailSender::class));
    }

    // --- Pengiriman email ------------------------------------------------

    #[Test]
    public function email_dikirim_ke_endpoint_dan_header_yang_benar(): void
    {
        $this->configure();

        Http::fake([
            'api.kirim.id/v1/messages' => Http::response([
                'message_id' => '9b1c7e2a-5d0f-4b8e-9a51-3f0c2d6e7a10',
                'status' => 'queued',
            ], 201),
        ]);

        $messageId = app(EmailSender::class)->send(
            'budi@contoh.test',
            'Pendaftaran diterima',
            '<p>Halo</p>',
            'enrollment-created-1',
            ['registration_number' => 'REG-2026-000001'],
        );

        $this->assertSame('9b1c7e2a-5d0f-4b8e-9a51-3f0c2d6e7a10', $messageId);

        Http::assertSent(function ($request): bool {
            $body = $request->data();

            return $request->url() === 'https://api.kirim.id/v1/messages'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer api_kirim'.str_repeat('a', 32))
                && $request->hasHeader('Idempotency-Key', 'enrollment-created-1')
                && $body['to'] === 'budi@contoh.test'
                && $body['sending_domain_id'] === 1
                // Email operasional harus transaksional: tetap terkirim ke
                // peserta yang berhenti berlangganan pemasaran.
                && $body['type'] === 'transactional';
        });
    }

    #[Test]
    public function galat_permanen_tidak_diulang(): void
    {
        $this->configure();

        Http::fake([
            'api.kirim.id/*' => Http::response([
                'message' => 'Domain pengirim belum aktif/terverifikasi.',
            ], 422),
        ]);

        $job = new SendKirimEmail('budi@contoh.test', 'Uji', '<p>Uji</p>');
        $job->handle(app(EmailSender::class));

        // Satu kali dicoba, lalu ditandai gagal permanen — tidak diulang.
        Http::assertSentCount(1);
    }

    // --- Webhook ---------------------------------------------------------

    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: string}
     */
    private function signed(array $payload, string $secret): array
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        return [$body, hash_hmac('sha256', $body, $secret)];
    }

    #[Test]
    public function webhook_menolak_tanda_tangan_yang_salah(): void
    {
        app(SettingStore::class)->set('integration.kirim.notif_webhook_secret', 'rahasia-uji');

        [$body] = $this->signed(['id' => 'evt_1', 'event' => 'push.clicked'], 'rahasia-uji');

        $this->call('POST', '/webhook/kirim/notif', [], [], [], [
            'HTTP_X_KIRIM_SIGNATURE' => 'tanda-tangan-palsu',
            'HTTP_X_KIRIM_EVENT' => 'push.clicked',
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertStatus(401);

        $this->assertSame('rejected_invalid', WebhookEvent::sole()->status);
    }

    #[Test]
    public function webhook_menerima_tanda_tangan_yang_sah(): void
    {
        app(SettingStore::class)->set('integration.kirim.notif_webhook_secret', 'rahasia-uji');

        [$body, $signature] = $this->signed([
            'id' => 'evt_1',
            'event' => 'push.clicked',
            'sent_at' => '2026-11-29T00:00:00Z',
            'data' => ['message_id' => 1, 'subscriber' => 'sub_1'],
        ], 'rahasia-uji');

        $this->call('POST', '/webhook/kirim/notif', [], [], [], [
            'HTTP_X_KIRIM_SIGNATURE' => $signature,
            'HTTP_X_KIRIM_EVENT' => 'push.clicked',
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertOk();

        $event = WebhookEvent::sole();

        $this->assertSame('processed', $event->status);
        $this->assertSame('evt_1', $event->external_id);
        $this->assertSame('push.clicked', $event->event);
    }

    #[Test]
    public function webhook_mengabaikan_pengiriman_ulang_peristiwa_yang_sama(): void
    {
        app(SettingStore::class)->set('integration.kirim.notif_webhook_secret', 'rahasia-uji');

        [$body, $signature] = $this->signed(['id' => 'evt_1', 'event' => 'push.subscribed'], 'rahasia-uji');

        $headers = [
            'HTTP_X_KIRIM_SIGNATURE' => $signature,
            'HTTP_X_KIRIM_EVENT' => 'push.subscribed',
            'CONTENT_TYPE' => 'application/json',
        ];

        $this->call('POST', '/webhook/kirim/notif', [], [], [], $headers, $body)->assertOk();
        $this->call('POST', '/webhook/kirim/notif', [], [], [], $headers, $body)->assertOk();

        // Hanya satu catatan diproses; percobaan ulang tidak menggandakan.
        $this->assertSame(1, WebhookEvent::where('status', 'processed')->count());
    }

    #[Test]
    public function webhook_menolak_bila_secret_belum_diatur(): void
    {
        [$body, $signature] = $this->signed(['id' => 'evt_1'], 'apa-pun');

        $this->call('POST', '/webhook/kirim/notif', [], [], [], [
            'HTTP_X_KIRIM_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertStatus(503);
    }

    // --- Halaman pengaturan ----------------------------------------------

    #[Test]
    public function hanya_owner_yang_dapat_membuka_pengaturan_integrasi(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/admin/integrasi')->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get('/admin/integrasi')->assertForbidden();
    }

    #[Test]
    public function nilai_rahasia_tidak_dikirim_ke_halaman_pengaturan(): void
    {
        $this->configure();

        $response = $this->actingAs(User::factory()->owner()->create())
            ->get('/admin/integrasi')
            ->assertOk()
            ->assertDontSee('api_kirim'.str_repeat('a', 32));

        // Halaman hanya memberi tahu bahwa rahasianya terisi, bukan nilainya.
        $secrets = $response->viewData('page')['props']['secrets'];

        $this->assertTrue($secrets[KirimClient::API_KEY_SETTING]);
    }

    #[Test]
    public function format_kunci_api_divalidasi(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put('/admin/integrasi', ['integration' => ['kirim' => ['api_key' => 'kunci-salah']]])
            ->assertSessionHasErrors('integration.kirim.api_key');
    }

    #[Test]
    public function mengosongkan_kolom_rahasia_tidak_menghapus_kunci_tersimpan(): void
    {
        $this->configure();

        $this->actingAs(User::factory()->owner()->create())
            ->put('/admin/integrasi', [
                'integration' => ['kirim' => ['from_name' => 'KITA', 'api_key' => '']],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'api_kirim'.str_repeat('a', 32),
            app(SettingStore::class)->get(KirimClient::API_KEY_SETTING),
        );
    }

    #[Test]
    public function uji_koneksi_memanggil_endpoint_account(): void
    {
        $this->configure();

        Http::fake([
            'api.kirim.id/v1/account' => Http::response(['email' => ['coins' => 8420]], 200),
        ]);

        $this->actingAs(User::factory()->owner()->create())
            ->post('/admin/integrasi/uji')
            ->assertSessionHasNoErrors();

        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.kirim.id/v1/account');
    }
}
