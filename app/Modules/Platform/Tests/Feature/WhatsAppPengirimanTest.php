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
use App\Modules\Platform\Enums\WhatsAppStatus;
use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Platform\Models\WhatsAppMessage;
use App\Modules\Platform\Services\WaSend\WaSendClient;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pengiriman WhatsApp lewat WaSend.
 *
 * Yang dijaga paling ketat di sini adalah penangkal kiriman ganda.
 * WaSend tidak menyediakan kunci idempotensi, sehingga penangkalnya
 * harus ada di sisi KITA — dan tanpa itu, satu percobaan ulang antrean
 * mengirim pesan kedua ke nomor yang sama. Bagi peserta itu dua
 * pemberitahuan kembar; bagi kode OTP itu dua kode yang sama-sama
 * tampak sah.
 */
class WhatsAppPengirimanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function aktifkan(): void
    {
        $s = app(SettingStore::class);
        $s->set(WaSendClient::API_KEY_SETTING, 'ws_'.str_repeat('a', 24));
        $s->set(WaSendClient::SESSION_SETTING, 'kita');
        $s->set(WaSendClient::ENABLED_SETTING, '1');
    }

    private function fakeKirimBerhasil(): void
    {
        Http::fake([
            'wasend.web.id/api/v1/sessions/kita/send/text' => Http::response([
                'ok' => true,
                'data' => ['message_id' => '3EB0C7F1A2B4D5E6F7A8', 'chat_id' => '6281234567890@c.us'],
            ]),
        ]);
    }

    #[Test]
    public function pesan_terkirim_dan_tercatat(): void
    {
        $this->aktifkan();
        $this->fakeKirimBerhasil();

        app()->call([new SendWhatsApp('081234567890', 'Halo', 'uji'), 'handle']);

        $this->assertDatabaseHas('whatsapp_messages', [
            // Disimpan dalam bentuk baku, bukan apa adanya dari formulir.
            'to' => '6281234567890',
            'purpose' => 'uji',
            'status' => WhatsAppStatus::Sent->value,
            'provider_message_id' => '3EB0C7F1A2B4D5E6F7A8',
        ]);
    }

    /**
     * Nomor dibakukan SEBELUM dikirim, bukan dibiarkan apa adanya.
     */
    #[Test]
    public function nomor_dibakukan_sebelum_dikirim_ke_wasend(): void
    {
        $this->aktifkan();
        $this->fakeKirimBerhasil();

        app()->call([new SendWhatsApp('+62 812-3456-7890', 'Halo'), 'handle']);

        Http::assertSent(fn ($request): bool => $request['to'] === '6281234567890'
            && $request['text'] === 'Halo');
    }

    /**
     * Pagar yang sebenarnya.
     */
    #[Test]
    public function percobaan_ulang_dengan_kunci_sama_tidak_mengirim_pesan_kedua(): void
    {
        $this->aktifkan();
        $this->fakeKirimBerhasil();

        $job = new SendWhatsApp('081234567890', 'Kode Anda 123456', 'otp', 'otp-7');

        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);

        Http::assertSentCount(1);
        $this->assertSame(1, WhatsAppMessage::query()->where('idempotency_key', 'otp-7')->count());
    }

    /**
     * Tanpa kunci idempotensi, tidak ada yang menahan pengiriman ulang —
     * dan itu memang disengaja untuk pesan yang boleh berulang.
     */
    #[Test]
    public function tanpa_kunci_idempotensi_pesan_boleh_dikirim_lagi(): void
    {
        $this->aktifkan();
        $this->fakeKirimBerhasil();

        $job = new SendWhatsApp('081234567890', 'Halo');
        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);

        Http::assertSentCount(2);
    }

    #[Test]
    public function integrasi_yang_belum_aktif_mencatat_dilewati_bukan_gagal(): void
    {
        Http::fake();

        app()->call([new SendWhatsApp('081234567890', 'Halo', 'uji'), 'handle']);

        Http::assertNothingSent();
        $this->assertDatabaseHas('whatsapp_messages', [
            'purpose' => 'uji',
            'status' => WhatsAppStatus::Skipped->value,
        ]);
    }

    /**
     * Saklar mati berarti berhenti seketika, tanpa menghapus kuncinya.
     */
    #[Test]
    public function saklar_mati_menghentikan_pengiriman_walau_kuncinya_terisi(): void
    {
        $this->aktifkan();
        app(SettingStore::class)->set(WaSendClient::ENABLED_SETTING, '0');
        Http::fake();

        app()->call([new SendWhatsApp('081234567890', 'Halo'), 'handle']);

        Http::assertNothingSent();
    }

    /**
     * Respons 200 yang membawa `"ok": false` tetap kegagalan. Tanpa
     * pemeriksaan itu, pesan yang tidak terkirim tercatat sebagai
     * berhasil — dan staf tidak punya cara mengetahuinya.
     */
    #[Test]
    public function respons_ok_false_dianggap_gagal_walau_statusnya_200(): void
    {
        $this->aktifkan();
        Http::fake([
            'wasend.web.id/*' => Http::response(['ok' => false, 'error' => 'Session belum siap'], 200),
        ]);

        try {
            app()->call([new SendWhatsApp('081234567890', 'Halo'), 'handle']);
        } catch (\Throwable) {
            // Dilempar ulang sebagai kegagalan sementara; yang diperiksa
            // adalah bahwa ia TIDAK tercatat sebagai terkirim.
        }

        $this->assertDatabaseMissing('whatsapp_messages', [
            'status' => WhatsAppStatus::Sent->value,
        ]);
    }

    #[Test]
    public function nomor_tidak_sah_dicatat_gagal_dan_tidak_diulang(): void
    {
        $this->aktifkan();
        Http::fake();

        app()->call([new SendWhatsApp('021-5551234', 'Halo', 'uji'), 'handle']);

        Http::assertNothingSent();
        $this->assertDatabaseHas('whatsapp_messages', [
            'purpose' => 'uji',
            'status' => WhatsAppStatus::Failed->value,
        ]);
    }

    // --- Tombol uji di panel admin ------------------------------------

    #[Test]
    public function uji_koneksi_hijau_ketika_session_working(): void
    {
        $this->aktifkan();
        Http::fake(['wasend.web.id/api/v1/sessions/kita' => Http::response([
            'ok' => true, 'data' => ['status' => 'WORKING'],
        ])]);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.integrations.test-whatsapp'))
            ->assertSessionHas('success');
    }

    /**
     * SCAN_QR_CODE tampak "hidup" tetapi tidak satu pun pesan akan
     * terkirim darinya. Tombol uji yang menyatakan hijau untuk keadaan
     * itu hanya menunda penemuan masalahnya.
     */
    #[Test]
    public function uji_koneksi_merah_ketika_session_belum_siap(): void
    {
        $this->aktifkan();
        Http::fake(['wasend.web.id/api/v1/sessions/kita' => Http::response([
            'ok' => true, 'data' => ['status' => 'SCAN_QR_CODE'],
        ])]);

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.integrations.test-whatsapp'))
            ->assertSessionHasErrors('wasend');
    }

    #[Test]
    public function staf_tidak_dapat_menyentuh_pengaturan_integrasi(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.integrations.test-whatsapp'))
            ->assertForbidden();
    }
}
