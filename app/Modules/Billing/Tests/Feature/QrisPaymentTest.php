<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Tests\Feature;

use App\Modules\Billing\Actions\CreatePayment;
use App\Modules\Billing\Enums\CallbackStatus;
use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentSucceeded;
use App\Modules\Billing\Exceptions\QrisRequestFailed;
use App\Modules\Billing\Jobs\SyncPaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentCallback;
use App\Modules\Billing\Services\PaymentGatewayManager;
use App\Modules\Billing\Services\Qris\QrisClient;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pembayaran QRIS: penerbitan QR, webhook, dan rekonsiliasi.
 *
 * Kontraknya diambil dari dokumentasi resmi gateway,
 * https://qris.academykita.co.id/docs.
 */
class QrisPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const API_KEY = 'kunci-rahasia-qris';

    private const WEBHOOK_SECRET = 'rahasia-webhook-qris';

    private const BASE_URL = 'https://qris.academykita.co.id/api/v1';

    private const REFERENCE = 'PAY-BP6VXQTJNSE6';

    private const HARGA = 5_000_000;

    private const KODE_UNIK = 784;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->configureQris();

        /*
         * Gateway menolak callback_url yang bukan https, dan APP_URL saat
         * pengujian adalah http://localhost. Tanpa baris ini seluruh
         * tagihan terbit TANPA webhook, dan tes webhook di bawah menguji
         * jalur yang tidak pernah dipakai di produksi.
         */
        URL::forceScheme('https');

        $this->fakeQris();
    }

    private function configureQris(): void
    {
        $settings = app(SettingStore::class);
        $settings->set(QrisClient::API_KEY_SETTING, self::API_KEY);
        $settings->set(QrisClient::WEBHOOK_SECRET_SETTING, self::WEBHOOK_SECRET);
        $settings->set(QrisClient::BASE_URL_SETTING, self::BASE_URL);
    }

    /**
     * Objek payment seperti yang dikembalikan gateway.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function objekPayment(array $overrides = []): array
    {
        return array_merge([
            'reference' => self::REFERENCE,
            'external_id' => 'INV-2026-000001',
            'status' => 'pending',
            'base_amount' => self::HARGA,
            'unique_code' => self::KODE_UNIK,
            'amount' => self::HARGA + self::KODE_UNIK,
            'qris_string' => '00020101021226610014COM.GO-JEK.WWW6304A1B2',
            'checkout_url' => 'https://qris.academykita.co.id/pay/'.self::REFERENCE,
            'return_url' => null,
            'expires_at' => now()->addMinutes(15)->toIso8601String(),
            'paid_at' => null,
            'gobiz_transaction_id' => null,
            'paid_manually' => false,
            'created_at' => now()->toIso8601String(),
        ], $overrides);
    }

    /**
     * Jawaban penerbitan tagihan berikutnya.
     *
     * Stub Http::fake() BERTUMPUK dan yang pertama cocok dipakai, jadi
     * memanggil Http::fake() lagi di tengah tes tidak menggantikan
     * jawaban yang sudah terdaftar. Isinya dibaca dari properti ini saat
     * permintaan tiba, supaya penerbitan kedua dapat menjawab berbeda
     * dari yang pertama.
     *
     * @var array<string, mixed>
     */
    private array $jawabanBerikutnya = [];

    private function fakeQris(): void
    {
        Http::fake([
            'qris.academykita.co.id/api/v1/payments' => fn () => Http::response(
                ['data' => $this->objekPayment($this->jawabanBerikutnya)],
                201,
            ),
            'api.kirim.id/*' => Http::response(['ok' => true]),
        ]);
    }

    private function qrisPayment(int $amount = self::HARGA): Payment
    {
        $enrollment = Enrollment::factory()
            ->status(EnrollmentStatus::PendingPayment)
            ->create(['total_amount' => $amount]);

        return app(CreatePayment::class)->handle(
            $enrollment,
            $enrollment->participant,
            (float) $amount,
            PaymentProvider::Qris,
        )['payment'];
    }

    /**
     * Mengirim webhook sebagaimana gateway mengirimnya: badan mentah,
     * tanda tangan di header, stempel waktu ikut ditandatangani.
     *
     * @param  array<string, mixed>  $data
     */
    private function kirimWebhook(
        array $data,
        string $event = 'payment.paid',
        ?string $secret = self::WEBHOOK_SECRET,
        ?int $timestamp = null,
    ): TestResponse {
        $body = json_encode(['event' => $event, 'data' => $data], JSON_THROW_ON_ERROR);
        $timestamp ??= time();

        return $this->call(
            'POST',
            route('webhook.qris'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_EVENT' => $event,
                'HTTP_X_WEBHOOK_TIMESTAMP' => (string) $timestamp,
                'HTTP_X_WEBHOOK_SIGNATURE' => hash_hmac(
                    'sha256',
                    $timestamp.'.'.$body,
                    (string) $secret,
                ),
            ],
            $body,
        );
    }

    // --- Penerbitan tagihan -------------------------------------------------

    #[Test]
    public function tagihan_qris_menyimpan_kode_bayar_dan_qr(): void
    {
        $payment = $this->qrisPayment()->refresh();

        $this->assertSame(self::REFERENCE, $payment->gateway_reference);
        $this->assertSame(
            'https://qris.academykita.co.id/pay/'.self::REFERENCE,
            $payment->payment_url,
        );
        $this->assertSame(
            '00020101021226610014COM.GO-JEK.WWW6304A1B2',
            $payment->qris_payload,
        );
    }

    #[Test]
    public function permintaan_membawa_kunci_api_nomor_invoice_dan_idempotency_key(): void
    {
        $payment = $this->qrisPayment()->refresh();

        Http::assertSent(function ($request) use ($payment): bool {
            if (! str_ends_with($request->url(), '/api/v1/payments')) {
                return false;
            }

            return ($request->header('X-Api-Key')[0] ?? '') === self::API_KEY
                && ($request->header('Idempotency-Key')[0] ?? '') === $payment->gateway_idempotency_key
                && $request['amount'] === self::HARGA
                && $request['external_id'] === $payment->invoice_number
                && $request['callback_url'] === route('webhook.qris');
        });
    }

    /**
     * Nominal yang harus dibayar adalah harga DITAMBAH kode unik gateway.
     * Menampilkan harga dasarnya membuat peserta mentransfer angka yang
     * tidak akan pernah dicocokkan.
     */
    #[Test]
    public function instruksi_menampilkan_nominal_termasuk_kode_unik(): void
    {
        $payment = $this->qrisPayment();

        $instruction = app(PaymentGatewayManager::class)
            ->for(PaymentProvider::Qris)
            ->createPayment($payment->refresh());

        $this->assertSame('qris', $instruction->kind);
        $this->assertSame('Rp 5.000.784', $instruction->details['Nominal']);
        $this->assertSame(self::REFERENCE, $instruction->details['Kode Bayar']);
        $this->assertNotNull($instruction->qrisPayload);
    }

    /**
     * Halaman tagihan memanggil gateway pada setiap kali muat. Tanpa
     * penjagaan ini setiap penyegaran menerbitkan tagihan QRIS baru —
     * dan tiap tagihan menahan satu kode unik sampai dua jam ke depan.
     */
    #[Test]
    public function qr_yang_masih_hidup_tidak_diterbitkan_ulang(): void
    {
        $payment = $this->qrisPayment();

        Http::fake();

        app(PaymentGatewayManager::class)
            ->for(PaymentProvider::Qris)
            ->createPayment($payment->refresh());

        Http::assertNothingSent();
    }

    #[Test]
    public function qr_yang_kedaluwarsa_diganti_dengan_kunci_idempotensi_baru(): void
    {
        $payment = $this->qrisPayment();
        $kunciLama = $payment->refresh()->gateway_idempotency_key;

        $this->travel(16)->minutes();

        $this->jawabanBerikutnya = ['reference' => 'PAY-BARU000001'];

        app(PaymentGatewayManager::class)
            ->for(PaymentProvider::Qris)
            ->createPayment($payment->refresh());

        $payment->refresh();

        $this->assertSame('PAY-BARU000001', $payment->gateway_reference);
        $this->assertNotSame($kunciLama, $payment->gateway_idempotency_key);
    }

    /**
     * Permintaan yang terputus tidak meninggalkan reference. Percobaan
     * berikutnya HARUS memakai kunci yang sama, supaya gateway
     * mengembalikan tagihan yang terlanjur dibuatnya alih-alih membuat
     * yang kedua.
     */
    #[Test]
    public function kunci_idempotensi_dipakai_ulang_setelah_penerbitan_gagal(): void
    {
        $payment = $this->qrisPayment();

        $payment->forceFill([
            'gateway_reference' => null,
            'raw_response' => null,
        ])->save();

        $kunci = $payment->gateway_idempotency_key;

        app(PaymentGatewayManager::class)
            ->for(PaymentProvider::Qris)
            ->createPayment($payment->refresh());

        $this->assertSame($kunci, $payment->refresh()->gateway_idempotency_key);

        Http::assertSent(fn ($request): bool => ! str_ends_with($request->url(), '/api/v1/payments')
            || ($request->header('Idempotency-Key')[0] ?? '') === $kunci);
    }

    #[Test]
    public function tagihan_yang_sudah_lewat_tenggat_tidak_menerbitkan_qr_baru(): void
    {
        $payment = $this->qrisPayment();
        $payment->forceFill(['expires_at' => now()->subHour()])->save();

        Http::fake();

        $instruction = app(PaymentGatewayManager::class)
            ->for(PaymentProvider::Qris)
            ->createPayment($payment->refresh());

        Http::assertNothingSent();
        $this->assertSame('qris_closed', $instruction->kind);
    }

    /**
     * Diterbitkan sebagai transfer manual lebih dulu, baru dialihkan ke
     * QRIS: tagihannya memang harus ada sebelum penjagaan nominal ini
     * dapat diuji sendirian.
     */
    #[Test]
    public function nominal_di_luar_jangkauan_ditolak_sebelum_dikirim(): void
    {
        $nominal = QrisClient::MAX_AMOUNT + 1;

        $enrollment = Enrollment::factory()
            ->status(EnrollmentStatus::PendingPayment)
            ->create(['total_amount' => $nominal]);

        $payment = app(CreatePayment::class)->handle(
            $enrollment,
            $enrollment->participant,
            (float) $nominal,
            PaymentProvider::Manual,
        )['payment'];

        $payment->forceFill(['provider' => PaymentProvider::Qris])->save();

        Http::fake();

        try {
            app(PaymentGatewayManager::class)
                ->for(PaymentProvider::Qris)
                ->createPayment($payment->refresh());

            $this->fail('Nominal di luar jangkauan seharusnya ditolak.');
        } catch (QrisRequestFailed $exception) {
            $this->assertStringContainsString('di luar jangkauan', $exception->getMessage());
        }

        // Yang penting bukan hanya galatnya, melainkan bahwa gateway
        // tidak pernah dihubungi untuk nominal yang pasti ditolaknya.
        Http::assertNothingSent();
    }

    // --- Webhook ------------------------------------------------------------

    #[Test]
    public function webhook_lunas_melunasi_tagihan(): void
    {
        Event::fake([PaymentSucceeded::class]);

        $payment = $this->qrisPayment();

        $this->kirimWebhook($this->objekPayment([
            'external_id' => $payment->invoice_number,
            'status' => 'paid',
            'qris_string' => null,
            'paid_at' => now()->toIso8601String(),
            'gobiz_transaction_id' => 'e2b1c9f0-aaaa',
        ]))->assertOk();

        $payment->refresh();

        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertNull($payment->qris_payload);

        Event::assertDispatched(PaymentSucceeded::class);

        $this->assertDatabaseHas('payment_callbacks', [
            'payment_id' => $payment->id,
            'provider' => PaymentProvider::Qris->value,
            'status' => CallbackStatus::Processed->value,
            'is_signature_valid' => true,
        ]);
    }

    #[Test]
    public function webhook_dengan_tanda_tangan_salah_ditolak(): void
    {
        $payment = $this->qrisPayment();

        $this->kirimWebhook(
            $this->objekPayment(['external_id' => $payment->invoice_number, 'status' => 'paid']),
            secret: 'secret-yang-salah',
        )->assertStatus(401);

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);

        $this->assertDatabaseHas('payment_callbacks', [
            'status' => CallbackStatus::RejectedInvalid->value,
            'is_signature_valid' => false,
        ]);
    }

    /**
     * Tanda tangan yang sah pun ditolak bila stempel waktunya sudah
     * lewat. Inilah yang menutup pemutaran ulang webhook yang pernah
     * tersadap.
     */
    #[Test]
    public function webhook_yang_stempel_waktunya_basi_ditolak(): void
    {
        $payment = $this->qrisPayment();

        $this->kirimWebhook(
            $this->objekPayment(['external_id' => $payment->invoice_number, 'status' => 'paid']),
            timestamp: time() - QrisClient::WEBHOOK_TOLERANCE_SECONDS - 60,
        )->assertStatus(401);

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    #[Test]
    public function webhook_yang_sama_tidak_melunasi_dua_kali(): void
    {
        Event::fake([PaymentSucceeded::class]);

        $payment = $this->qrisPayment();

        $data = $this->objekPayment([
            'external_id' => $payment->invoice_number,
            'status' => 'paid',
            'paid_at' => now()->toIso8601String(),
        ]);

        $this->kirimWebhook($data)->assertOk();
        $this->kirimWebhook($data)->assertOk();

        Event::assertDispatchedTimes(PaymentSucceeded::class, 1);

        $this->assertDatabaseHas('payment_callbacks', [
            'payment_id' => $payment->id,
            'status' => CallbackStatus::IgnoredDuplicate->value,
        ]);
    }

    /**
     * Yang dibandingkan adalah `base_amount`, bukan `amount` — yang
     * terakhir sudah ditambahi kode unik dan karena itu memang tidak
     * pernah sama dengan nilai tagihan kita.
     */
    #[Test]
    public function webhook_dengan_nominal_dasar_berbeda_tidak_melunasi(): void
    {
        $payment = $this->qrisPayment();

        $this->kirimWebhook($this->objekPayment([
            'external_id' => $payment->invoice_number,
            'status' => 'paid',
            'base_amount' => 1_000,
            'amount' => 1_784,
        ]))->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);

        $this->assertDatabaseHas('payment_callbacks', [
            'payment_id' => $payment->id,
            'status' => CallbackStatus::AmountMismatch->value,
        ]);
    }

    /**
     * QR gateway hanya hidup 15 menit, sementara tagihan kita berjam-jam.
     * Menutup tagihan di sini berarti merampas kursi peserta yang baru
     * hendak membayar.
     */
    #[Test]
    public function webhook_kedaluwarsa_membuang_qr_tanpa_menutup_tagihan(): void
    {
        $payment = $this->qrisPayment();

        $this->kirimWebhook(
            $this->objekPayment([
                'external_id' => $payment->invoice_number,
                'status' => 'expired',
                'qris_string' => null,
            ]),
            event: 'payment.expired',
        )->assertOk();

        $payment->refresh();

        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertNull($payment->qris_payload);
    }

    /**
     * Laporan GoPay yang sangat terlambat membuat tagihan berpindah dari
     * expired ke paid. Dokumentasinya tegas: paid selalu status yang
     * benar, juga sesudah expired.
     */
    #[Test]
    public function webhook_lunas_setelah_kedaluwarsa_tetap_melunasi(): void
    {
        $payment = $this->qrisPayment();

        $this->kirimWebhook(
            $this->objekPayment(['external_id' => $payment->invoice_number, 'status' => 'expired']),
            event: 'payment.expired',
        )->assertOk();

        $this->kirimWebhook($this->objekPayment([
            'external_id' => $payment->invoice_number,
            'status' => 'paid',
            'paid_at' => now()->toIso8601String(),
        ]))->assertOk();

        $this->assertSame(PaymentStatus::Paid, $payment->refresh()->status);
    }

    #[Test]
    public function webhook_untuk_tagihan_tak_dikenal_dijawab_2xx_dan_dicatat(): void
    {
        $this->kirimWebhook($this->objekPayment([
            'external_id' => 'INV-2026-999999',
            'status' => 'paid',
        ]))->assertOk();

        $this->assertDatabaseHas('payment_callbacks', [
            'payment_id' => null,
            'provider' => PaymentProvider::Qris->value,
            'status' => CallbackStatus::Received->value,
            'is_signature_valid' => true,
        ]);
    }

    /**
     * Badan webhook disimpan apa adanya untuk jejak audit, tetapi
     * pengirim yang tidak jujur tidak boleh memakainya menggelembungkan
     * basis data.
     */
    #[Test]
    public function badan_webhook_dipangkas_sebelum_disimpan(): void
    {
        $payment = $this->qrisPayment();

        $this->kirimWebhook($this->objekPayment([
            'external_id' => $payment->invoice_number,
            'status' => 'paid',
            'catatan' => str_repeat('a', 2_000),
        ]))->assertOk();

        /** @var PaymentCallback $callback */
        $callback = PaymentCallback::where('payment_id', $payment->id)->firstOrFail();

        $this->assertSame(500, mb_strlen($callback->payload['data']['catatan']));
    }

    // --- Rekonsiliasi -------------------------------------------------------

    /**
     * Webhook bisa hilang: server kita sempat mati, atau gateway menyerah
     * setelah lima percobaan. Tanpa rekonsiliasi peserta sudah membayar
     * tetapi kursinya tidak pernah dikunci.
     */
    #[Test]
    public function rekonsiliasi_melunasi_tagihan_yang_webhooknya_tidak_pernah_sampai(): void
    {
        Event::fake([PaymentSucceeded::class]);

        $payment = $this->qrisPayment();

        Http::fake([
            'qris.academykita.co.id/api/v1/payments/'.self::REFERENCE => Http::response([
                'data' => $this->objekPayment([
                    'external_id' => $payment->invoice_number,
                    'status' => 'paid',
                    'paid_at' => now()->toIso8601String(),
                ]),
            ]),
        ]);

        $this->travel(SyncPaymentStatus::MIN_AGE_MINUTES + 1)->minutes();

        app(SyncPaymentStatus::class)->handle(app(PaymentGatewayManager::class));

        $this->assertSame(PaymentStatus::Paid, $payment->refresh()->status);
        Event::assertDispatched(PaymentSucceeded::class);
    }

    #[Test]
    public function rekonsiliasi_tidak_melunasi_tagihan_yang_masih_menunggu(): void
    {
        $payment = $this->qrisPayment();

        Http::fake([
            'qris.academykita.co.id/api/v1/payments/'.self::REFERENCE => Http::response([
                'data' => $this->objekPayment(['external_id' => $payment->invoice_number]),
            ]),
        ]);

        $this->travel(SyncPaymentStatus::MIN_AGE_MINUTES + 1)->minutes();

        app(SyncPaymentStatus::class)->handle(app(PaymentGatewayManager::class));

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    /**
     * Jawaban GET melunasi tagihan tanpa melewati tanda tangan webhook,
     * jadi nominalnya tetap harus cocok.
     */
    #[Test]
    public function rekonsiliasi_menolak_nominal_dasar_yang_tidak_cocok(): void
    {
        $payment = $this->qrisPayment();

        Http::fake([
            'qris.academykita.co.id/api/v1/payments/'.self::REFERENCE => Http::response([
                'data' => $this->objekPayment([
                    'external_id' => $payment->invoice_number,
                    'status' => 'paid',
                    'base_amount' => 1_000,
                    'amount' => 1_784,
                ]),
            ]),
        ]);

        $this->travel(SyncPaymentStatus::MIN_AGE_MINUTES + 1)->minutes();

        app(SyncPaymentStatus::class)->handle(app(PaymentGatewayManager::class));

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    // --- Ketersediaan & saklar ---------------------------------------------

    #[Test]
    public function tanpa_kunci_api_qris_tidak_ditawarkan(): void
    {
        app(SettingStore::class)->set(QrisClient::API_KEY_SETTING, '');

        $this->assertNotContains(
            PaymentProvider::Qris,
            app(PaymentGatewayManager::class)->available(),
        );
    }

    #[Test]
    public function qris_ditawarkan_setelah_kunci_api_diisi(): void
    {
        $this->assertContains(
            PaymentProvider::Qris,
            app(PaymentGatewayManager::class)->available(),
        );
    }

    #[Test]
    public function saklar_yang_dimatikan_menyembunyikan_cara_pembayaran(): void
    {
        app(SettingStore::class)->set(PaymentProvider::Qris->enabledSetting(), '0');

        $this->assertNotContains(
            PaymentProvider::Qris,
            app(PaymentGatewayManager::class)->available(),
        );
    }

    /**
     * Kredensial tetap tersimpan ketika saklarnya dimatikan: menyalakannya
     * kembali tidak boleh menuntut pengetikan ulang.
     */
    #[Test]
    public function mematikan_saklar_tidak_menghapus_kredensial(): void
    {
        $settings = app(SettingStore::class);
        $settings->set(PaymentProvider::Qris->enabledSetting(), '0');

        $this->assertTrue(app(QrisClient::class)->isConfigured());

        $settings->set(PaymentProvider::Qris->enabledSetting(), '1');

        $this->assertContains(
            PaymentProvider::Qris,
            app(PaymentGatewayManager::class)->available(),
        );
    }

    /**
     * Seluruh saklar mati akan membuat setiap pendaftaran berakhir pada
     * halaman tanpa satu pun tombol bayar.
     */
    #[Test]
    public function transfer_manual_tetap_ditawarkan_ketika_seluruh_saklar_mati(): void
    {
        $settings = app(SettingStore::class);

        foreach (PaymentProvider::cases() as $provider) {
            $settings->set($provider->enabledSetting(), '0');
        }

        $this->assertSame(
            [PaymentProvider::Manual],
            app(PaymentGatewayManager::class)->available(),
        );
    }
}
