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
use App\Modules\Billing\Jobs\SyncPaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentCallback;
use App\Modules\Billing\Services\Duitku\DuitkuClient;
use App\Modules\Billing\Services\PaymentGatewayManager;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pembayaran online Duitku: penerbitan invoice, callback, dan rekonsiliasi.
 *
 * Kontraknya diambil dari SDK resmi Duitku (github.com/duitkupg/duitku-php),
 * karena docs.duitku.com menolak akses otomatis.
 */
class DuitkuPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const MERCHANT_CODE = 'DS12345';

    private const API_KEY = 'kunci-rahasia-duitku';

    private const PAYMENT_URL = 'https://app-sandbox.duitku.com/redirect/abc';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->configureDuitku();
        $this->fakeDuitku();
    }

    private function configureDuitku(): void
    {
        $settings = app(SettingStore::class);
        $settings->set(DuitkuClient::MERCHANT_CODE_SETTING, self::MERCHANT_CODE);
        $settings->set(DuitkuClient::API_KEY_SETTING, self::API_KEY);
        $settings->set(DuitkuClient::SANDBOX_SETTING, '1');
    }

    private function fakeDuitku(): void
    {
        Http::fake([
            'api-sandbox.duitku.com/api/merchant/createInvoice' => Http::response([
                'merchantCode' => self::MERCHANT_CODE,
                'reference' => 'D1234567',
                'paymentUrl' => self::PAYMENT_URL,
                'statusCode' => '00',
                'statusMessage' => 'SUCCESS',
            ]),
            'api.kirim.id/*' => Http::response(['ok' => true]),
        ]);
    }

    /**
     * Stub Http::fake() bersifat menumpuk dan yang pertama cocok dipakai,
     * sehingga jawaban status didaftarkan per tes — bukan di setUp — agar
     * tes yang menguji "belum lunas" tidak kebagian jawaban "lunas".
     */
    private function fakeStatus(string $statusCode): void
    {
        Http::fake([
            'api-sandbox.duitku.com/api/merchant/transactionStatus' => Http::response([
                'reference' => 'D1234567',
                'statusCode' => $statusCode,
                'statusMessage' => $statusCode === '00' ? 'SUCCESS' : 'PROCESS',
            ]),
        ]);
    }

    private function duitkuPayment(int $amount = 5_000_000): Payment
    {
        $enrollment = Enrollment::factory()
            ->status(EnrollmentStatus::PendingPayment)
            ->create(['total_amount' => $amount]);

        return app(CreatePayment::class)->handle(
            $enrollment,
            $enrollment->participant,
            (float) $amount,
            PaymentProvider::Duitku,
        )['payment'];
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function callbackPayload(Payment $payment, array $overrides = []): array
    {
        $payload = array_merge([
            'merchantCode' => self::MERCHANT_CODE,
            'amount' => (string) (int) round((float) $payment->total_amount),
            'merchantOrderId' => $payment->invoice_number,
            'productDetail' => 'Pembayaran '.$payment->invoice_number,
            'paymentCode' => 'VC',
            'resultCode' => '00',
            'reference' => 'D1234567',
        ], $overrides);

        if (! array_key_exists('signature', $overrides)) {
            $payload['signature'] = md5(
                $payload['merchantCode'].$payload['amount'].$payload['merchantOrderId'].self::API_KEY,
            );
        }

        return $payload;
    }

    // --- Penerbitan invoice -------------------------------------------------

    #[Test]
    public function tagihan_duitku_menyimpan_tautan_pembayaran(): void
    {
        $payment = $this->duitkuPayment()->refresh();

        $this->assertSame(self::PAYMENT_URL, $payment->payment_url);
        $this->assertSame('D1234567', $payment->gateway_reference);
        $this->assertSame($payment->invoice_number, $payment->merchant_order_id);
    }

    #[Test]
    public function permintaan_membawa_tanda_tangan_sha256_di_header(): void
    {
        $payment = $this->duitkuPayment();

        Http::assertSent(function ($request) use ($payment): bool {
            if (! str_ends_with($request->url(), '/createInvoice')) {
                return false;
            }

            $timestamp = $request->header('x-duitku-timestamp')[0] ?? '';

            return $request->header('x-duitku-merchantcode')[0] === self::MERCHANT_CODE
                && ($request->header('x-duitku-signature')[0] ?? '') === hash(
                    'sha256',
                    self::MERCHANT_CODE.$timestamp.self::API_KEY,
                )
                && $request['merchantOrderId'] === $payment->invoice_number
                && $request['paymentAmount'] === 5_000_000;
        });
    }

    /**
     * Halaman tagihan memanggil gateway pada setiap kali muat. Tanpa
     * penjagaan ini, setiap penyegaran menerbitkan invoice Duitku baru.
     */
    #[Test]
    public function invoice_duitku_tidak_diterbitkan_ulang_saat_halaman_dimuat_lagi(): void
    {
        $payment = $this->duitkuPayment();

        Http::fake();

        app(PaymentGatewayManager::class)
            ->for(PaymentProvider::Duitku)
            ->createPayment($payment->refresh());

        Http::assertNothingSent();
    }

    #[Test]
    public function tanpa_kredensial_duitku_peserta_hanya_melihat_transfer_manual(): void
    {
        $settings = app(SettingStore::class);
        $settings->set(DuitkuClient::MERCHANT_CODE_SETTING, '');
        $settings->set(DuitkuClient::API_KEY_SETTING, '');

        $this->assertSame(
            [PaymentProvider::Manual],
            app(PaymentGatewayManager::class)->available(),
        );
    }

    // --- Callback -----------------------------------------------------------

    #[Test]
    public function callback_sah_melunasi_tagihan_dan_pendaftarannya(): void
    {
        $payment = $this->duitkuPayment();

        $this->post('/webhook/duitku', $this->callbackPayload($payment))->assertOk();

        $payment->refresh();

        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('VC', $payment->method);
        $this->assertSame(
            EnrollmentStatus::Paid,
            Enrollment::findOrFail($payment->payable_id)->status,
        );
    }

    /**
     * Duitku mengulang callback yang tidak dijawab. Pengulangan itu — dan
     * pemutaran ulang callback lama oleh penyerang — tidak boleh mengubah
     * pendaftaran untuk kedua kalinya.
     */
    #[Test]
    public function callback_ganda_hanya_melunasi_sekali(): void
    {
        $payment = $this->duitkuPayment();
        $payload = $this->callbackPayload($payment);

        $this->post('/webhook/duitku', $payload)->assertOk();

        $paidAt = $payment->refresh()->paid_at;

        $this->travel(5)->minutes();
        $this->post('/webhook/duitku', $payload)->assertOk();

        $payment->refresh();

        $this->assertEquals($paidAt, $payment->paid_at, 'Waktu pelunasan bergeser oleh callback kedua.');
        $this->assertSame(
            [CallbackStatus::Processed, CallbackStatus::IgnoredDuplicate],
            PaymentCallback::orderBy('id')->pluck('status')->all(),
        );
    }

    #[Test]
    public function callback_ganda_memancarkan_pelunasan_sekali(): void
    {
        $payment = $this->duitkuPayment();
        $payload = $this->callbackPayload($payment);

        Event::fake([PaymentSucceeded::class]);

        $this->post('/webhook/duitku', $payload)->assertOk();
        $this->post('/webhook/duitku', $payload)->assertOk();

        Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
    }

    #[Test]
    public function tanda_tangan_yang_tidak_cocok_ditolak_dan_tetap_dicatat(): void
    {
        $payment = $this->duitkuPayment();

        $this->post('/webhook/duitku', $this->callbackPayload($payment, [
            'signature' => str_repeat('0', 32),
        ]))->assertForbidden();

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);

        $callback = PaymentCallback::firstOrFail();
        $this->assertFalse($callback->is_signature_valid);
        $this->assertSame(CallbackStatus::RejectedInvalid, $callback->status);
    }

    /**
     * Tanda tangan dihitung dari kode merchant yang ikut dikirim. Tanpa
     * memastikan kodenya milik kita, penyerang tinggal memakai kode dan
     * kunci merchant Duitku miliknya sendiri.
     */
    #[Test]
    public function callback_dari_kode_merchant_lain_ditolak(): void
    {
        $payment = $this->duitkuPayment();

        $this->post('/webhook/duitku', $this->callbackPayload($payment, [
            'merchantCode' => 'DS99999',
        ]))->assertForbidden();

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    #[Test]
    public function nominal_yang_tidak_cocok_tidak_melunasi_tagihan(): void
    {
        $payment = $this->duitkuPayment();

        $this->post('/webhook/duitku', $this->callbackPayload($payment, [
            'amount' => '10000',
        ]))->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
        $this->assertSame(CallbackStatus::AmountMismatch, PaymentCallback::firstOrFail()->status);
    }

    #[Test]
    public function callback_yang_bukan_sukses_tidak_melunasi_tagihan(): void
    {
        $payment = $this->duitkuPayment();

        $this->post('/webhook/duitku', $this->callbackPayload($payment, [
            'resultCode' => '01',
        ]))->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
        $this->assertSame(CallbackStatus::Received, PaymentCallback::firstOrFail()->status);
    }

    // --- Rekonsiliasi -------------------------------------------------------

    #[Test]
    public function rekonsiliasi_melunasi_tagihan_yang_callback_nya_tidak_pernah_sampai(): void
    {
        $payment = $this->duitkuPayment();

        $this->fakeStatus('00');
        $this->travel(SyncPaymentStatus::MIN_AGE_MINUTES + 1)->minutes();

        app(SyncPaymentStatus::class)->handle(app(PaymentGatewayManager::class));

        $this->assertSame(PaymentStatus::Paid, $payment->refresh()->status);
        $this->assertSame(
            EnrollmentStatus::Paid,
            Enrollment::findOrFail($payment->payable_id)->status,
        );
    }

    /**
     * Tagihan yang baru dibuat dilewati: peserta umumnya masih berada di
     * halaman Duitku, dan menanyakannya hanya menghabiskan kuota.
     */
    #[Test]
    public function rekonsiliasi_melewati_tagihan_yang_masih_baru(): void
    {
        $payment = $this->duitkuPayment();

        // Jawaban "lunas" sengaja disiapkan: bila job tetap menanyakan
        // tagihan yang masih baru, tes ini gagal.
        $this->fakeStatus('00');

        app(SyncPaymentStatus::class)->handle(app(PaymentGatewayManager::class));

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    #[Test]
    public function rekonsiliasi_tidak_mengubah_tagihan_yang_belum_dibayar(): void
    {
        $payment = $this->duitkuPayment();

        $this->fakeStatus('01');
        $this->travel(SyncPaymentStatus::MIN_AGE_MINUTES + 1)->minutes();

        app(SyncPaymentStatus::class)->handle(app(PaymentGatewayManager::class));

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }
}
