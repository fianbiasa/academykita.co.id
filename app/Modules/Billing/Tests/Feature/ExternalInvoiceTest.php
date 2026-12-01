<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Tests\Feature;

use App\Modules\Billing\Actions\CreatePayment;
use App\Modules\Billing\Actions\VerifyManualPayment;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Jobs\IssueExternalInvoice;
use App\Modules\Billing\Jobs\MarkExternalInvoicePaid;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Contracts\InvoiceIssuer;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Services\Kirim\KirimClient;
use App\Modules\Shared\Enums\ReviewStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use ReflectionProperty;
use Tests\TestCase;

/**
 * Penerbitan invoice kirim.id pada alur pembayaran.
 *
 * Sumber: https://panduan.kirim.id/invoice/developer/api-invoice
 */
class ExternalInvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function configureKirim(): void
    {
        app(SettingStore::class)->set(KirimClient::API_KEY_SETTING, 'api_kirim'.str_repeat('a', 32));
    }

    private function fakeInvoiceApi(): void
    {
        Http::fake([
            'api.kirim.id/v1/invoice/invoices' => Http::response([
                'id' => 4321,
                'number' => 'INV-2026-000001',
                'status' => 'unpaid',
                'public_url' => 'https://inv.kirim.id/x/abc',
                'pdf_url' => 'https://inv.kirim.id/x/abc.pdf',
            ], 201),
            'api.kirim.id/v1/invoice/invoices/*' => Http::response(['ok' => true]),
        ]);
    }

    private function createPaymentFor(Enrollment $enrollment): Payment
    {
        return app(CreatePayment::class)->handle(
            $enrollment,
            $enrollment->participant,
            (float) $enrollment->total_amount,
        )['payment'];
    }

    // --- Pengiriman job -----------------------------------------------------

    #[Test]
    public function tagihan_baru_mengantre_penerbitan_invoice(): void
    {
        Queue::fake();

        $payment = $this->createPaymentFor(Enrollment::factory()->create());

        Queue::assertPushed(
            IssueExternalInvoice::class,
            fn (IssueExternalInvoice $job): bool => $this->jobPaymentId($job) === $payment->id,
        );
    }

    /**
     * Peserta yang menyegarkan halaman mendapat tagihan yang sama. Tanpa
     * penjagaan ini, setiap muat ulang menerbitkan satu invoice baru.
     */
    #[Test]
    public function tagihan_yang_dipakai_ulang_tidak_mengantre_invoice_lagi(): void
    {
        $enrollment = Enrollment::factory()->create();
        $this->createPaymentFor($enrollment);

        Queue::fake();

        $this->createPaymentFor($enrollment);

        Queue::assertNothingPushed();
    }

    // --- Isi invoice --------------------------------------------------------

    #[Test]
    public function invoice_diterbitkan_dengan_nomor_dan_nominal_tagihan_kita(): void
    {
        $this->configureKirim();
        $this->fakeInvoiceApi();

        $enrollment = Enrollment::factory()->create(['total_amount' => 5_000_000]);
        $payment = $this->createPaymentFor($enrollment);

        Http::assertSent(function ($request) use ($payment, $enrollment): bool {
            if (! str_ends_with($request->url(), '/invoice/invoices')) {
                return false;
            }

            return $request['number'] === $payment->invoice_number
                && $request['items'][0]['price'] === 5_000_000
                && $request['items'][0]['qty'] === 1
                && $request['customer']['email'] === $enrollment->participant->email
                && $request['publish'] === true;
        });
    }

    #[Test]
    public function tautan_invoice_tersimpan_pada_tagihan(): void
    {
        $this->configureKirim();
        $this->fakeInvoiceApi();

        $payment = $this->createPaymentFor(Enrollment::factory()->create());
        $payment->refresh();

        $this->assertSame(4321, $payment->external_invoice_id);
        $this->assertSame('https://inv.kirim.id/x/abc', $payment->external_invoice_url);
        $this->assertSame('https://inv.kirim.id/x/abc.pdf', $payment->external_invoice_pdf_url);
    }

    #[Test]
    public function invoice_dikirim_lewat_email_setelah_diterbitkan(): void
    {
        $this->configureKirim();
        $this->fakeInvoiceApi();

        $this->createPaymentFor(Enrollment::factory()->create());

        Http::assertSent(
            fn ($request): bool => str_ends_with($request->url(), '/invoice/invoices/4321/send'),
        );
    }

    #[Test]
    public function penerbitan_tidak_diulang_bila_tagihan_sudah_punya_invoice(): void
    {
        $this->configureKirim();
        $this->fakeInvoiceApi();

        $payment = $this->createPaymentFor(Enrollment::factory()->create());

        Http::fake();

        // Menjalankan ulang job, seperti yang dilakukan antrean saat retry.
        (new IssueExternalInvoice($payment->id))->handle(app(InvoiceIssuer::class));

        Http::assertNothingSent();
    }

    // --- Tanpa konfigurasi --------------------------------------------------

    #[Test]
    public function tanpa_kunci_api_tidak_ada_permintaan_ke_layanan_luar(): void
    {
        Http::fake();

        $payment = $this->createPaymentFor(Enrollment::factory()->create());

        Http::assertNothingSent();
        $this->assertNull($payment->fresh()?->external_invoice_id);
    }

    /**
     * Invoice yang tidak pernah terbit harus meninggalkan jejak.
     *
     * Sebelum pagar ini, kedua job keluar diam-diam ketika kunci API
     * belum diisi: tidak ada invoice, tidak ada galat, tidak ada baris log
     * apa pun. Staf hanya melihat tagihan tanpa tautan invoice dan tidak
     * punya satu pun cara mengetahui sebabnya.
     *
     * Level-nya ikut diuji, bukan hanya bunyinya. Produksi berjalan dengan
     * LOG_LEVEL=warning; pesan `info` tidak akan pernah tertulis, dan tes
     * yang hanya memeriksa pesannya akan tetap hijau sambil jejaknya tidak
     * pernah sampai ke berkas mana pun.
     */
    #[Test]
    public function tanpa_kunci_api_ketidakhadiran_invoice_dicatat(): void
    {
        Http::fake();

        $payment = $this->createPaymentFor(Enrollment::factory()->create());

        $tertangkap = [];

        Log::listen(function (MessageLogged $pesan) use (&$tertangkap): void {
            $tertangkap[] = [$pesan->level, $pesan->message];
        });

        (new IssueExternalInvoice($payment->id))->handle(app(InvoiceIssuer::class));
        (new MarkExternalInvoicePaid($payment->id))->handle(app(InvoiceIssuer::class));

        $pesanInvoice = array_values(array_filter(
            $tertangkap,
            fn (array $baris): bool => stripos($baris[1], 'invoice') !== false,
        ));

        $this->assertCount(2, $pesanInvoice, 'Kedua job harus meninggalkan jejak masing-masing.');

        foreach ($pesanInvoice as [$level, $pesan]) {
            $this->assertContains(
                $level,
                ['warning', 'error', 'critical', 'alert', 'emergency'],
                "Pesan \"{$pesan}\" ditulis di level {$level}; produksi memakai "
                .'LOG_LEVEL=warning dan tidak akan pernah menuliskannya.',
            );
        }
    }

    /**
     * Invoice adalah pelengkap. Kegagalan di sisi kirim.id tidak boleh
     * membatalkan pembuatan tagihan — peserta tetap harus bisa membayar.
     */
    #[Test]
    public function kegagalan_penerbitan_tidak_membatalkan_tagihan(): void
    {
        $this->configureKirim();

        Http::fake([
            'api.kirim.id/v1/invoice/invoices' => Http::response(['message' => 'Data tidak valid.'], 422),
        ]);

        $payment = $this->createPaymentFor(Enrollment::factory()->create());
        $payment->refresh();

        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertNull($payment->external_invoice_id);
    }

    // --- Pelunasan ----------------------------------------------------------

    #[Test]
    public function verifikasi_staf_menandai_invoice_lunas_di_kirim_id(): void
    {
        $this->configureKirim();
        $this->fakeInvoiceApi();

        $payment = $this->createPaymentFor(Enrollment::factory()->create());
        $proof = $this->proofFor($payment);

        Queue::fake();

        app(VerifyManualPayment::class)->approve($proof, User::factory()->staff()->create());

        Queue::assertPushed(
            MarkExternalInvoicePaid::class,
            fn (MarkExternalInvoicePaid $job): bool => $this->jobPaymentId($job) === $payment->id,
        );
    }

    #[Test]
    public function tagihan_tanpa_invoice_luar_tidak_mengantre_pelunasan(): void
    {
        $payment = $this->createPaymentFor(Enrollment::factory()->create());
        $proof = $this->proofFor($payment);

        Queue::fake();

        app(VerifyManualPayment::class)->approve($proof, User::factory()->staff()->create());

        Queue::assertNotPushed(MarkExternalInvoicePaid::class);
    }

    private function proofFor(Payment $payment): PaymentProof
    {
        return PaymentProof::create([
            'payment_id' => $payment->id,
            'sender_name' => 'Peserta Uji',
            'file_path' => 'proofs/uji.jpg',
            'original_name' => 'uji.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1024,
            'status' => ReviewStatus::Pending,
        ]);
    }

    /**
     * Membaca paymentId dari job yang propertinya privat.
     */
    private function jobPaymentId(object $job): int
    {
        return (int) (new ReflectionProperty($job, 'paymentId'))->getValue($job);
    }

    /**
     * Tautan publiknya belum tentu ikut di respons pembuatan.
     *
     * `publish` berlangsung sebagai akibat dari permintaan yang sama, dan
     * jawabannya kerap sudah disusun sebelum tautannya terbit. Dulu null
     * itu ikut tersimpan apa adanya, dan satu-satunya gejalanya adalah
     * tautan "Lihat invoice resmi" yang tidak pernah muncul di halaman
     * tagihan peserta — padahal invoicenya ada di kirim.id, sudah terbit,
     * dan sudah terkirim ke pelanggannya.
     */
    #[Test]
    public function tautan_invoice_dibaca_ulang_ketika_respons_pembuatan_belum_memuatnya(): void
    {
        $this->configureKirim();

        Http::fake([
            'api.kirim.id/v1/invoice/invoices' => Http::response([
                'id' => 4321,
                'number' => 'INV-2026-000001',
                'status' => 'unpaid',
                // Persis seperti kirim.id di produksi: tautannya belum ada.
                'public_url' => null,
                'pdf_url' => null,
            ], 201),
            'api.kirim.id/v1/invoice/invoices/4321' => Http::response([
                'id' => 4321,
                'number' => 'INV-2026-000001',
                'status' => 'unpaid',
                'public_url' => 'https://kirim.id/invoice/abc/',
                'pdf_url' => 'https://kirim.id/invoice/abc/pdf',
            ]),
            'api.kirim.id/v1/invoice/invoices/*' => Http::response(['ok' => true]),
        ]);

        $enrollment = Enrollment::factory()->create(['total_amount' => 5_000_000]);
        $payment = $this->createPaymentFor($enrollment);

        $this->assertSame(
            'https://kirim.id/invoice/abc/',
            $payment->refresh()->external_invoice_url,
        );
        $this->assertSame(
            'https://kirim.id/invoice/abc/pdf',
            $payment->external_invoice_pdf_url,
        );
    }

    /**
     * Menandai lunas saja tidak mengirimkan surat apa pun.
     *
     * Peserta menerima invoice tagihan saat terbit, lalu tidak pernah
     * menerima versi lunasnya — padahal dokumen itulah yang ia butuhkan
     * untuk klaim ke kantornya. Pernah terjadi di produksi: invoice 63
     * berstatus lunas di kirim.id, tanpa satu pun kiriman menyusul.
     */
    #[Test]
    public function invoice_dikirim_ulang_setelah_ditandai_lunas(): void
    {
        $this->configureKirim();

        Http::fake([
            'api.kirim.id/v1/invoice/invoices' => Http::response([
                'id' => 4321,
                'number' => 'INV-2026-000001',
                'status' => 'unpaid',
                'public_url' => 'https://kirim.id/invoice/abc/',
                'pdf_url' => 'https://kirim.id/invoice/abc/pdf',
            ], 201),
            'api.kirim.id/v1/invoice/invoices/*' => Http::response(['ok' => true]),
        ]);

        $payment = $this->createPaymentFor(Enrollment::factory()->create());

        // Penerbitannya sendiri sudah memanggil /send sekali. Yang
        // dibuktikan di sini adalah kiriman KEDUA, setelah pelunasan.
        $sebelum = $this->jumlahKiriman();

        (new MarkExternalInvoicePaid($payment->id))->handle(app(InvoiceIssuer::class));

        Http::assertSent(
            fn ($request): bool => str_ends_with($request->url(), '/invoice/invoices/4321/paid'),
        );
        $this->assertSame($sebelum + 1, $this->jumlahKiriman());
    }

    /**
     * Pelunasan yang gagal tidak boleh diikuti kiriman yang menyatakan
     * sebaliknya: invoice di kirim.id masih berstatus belum dibayar.
     */
    #[Test]
    public function invoice_tidak_dikirim_ulang_bila_pelunasannya_gagal(): void
    {
        $this->configureKirim();

        /*
         * Satu panggilan fake saja. Memanggilnya dua kali hanya menumpuk
         * stub: pola yang didaftarkan lebih dulu tetap menang, sehingga
         * jawaban 422 yang ditambahkan belakangan tidak pernah terpakai.
         */
        Http::fake([
            'api.kirim.id/v1/invoice/invoices/4321/paid' => Http::response(
                ['message' => 'Invoice sudah dibatalkan.'],
                422,
            ),
            'api.kirim.id/v1/invoice/invoices' => Http::response([
                'id' => 4321,
                'number' => 'INV-2026-000001',
                'status' => 'unpaid',
                'public_url' => 'https://kirim.id/invoice/abc/',
                'pdf_url' => 'https://kirim.id/invoice/abc/pdf',
            ], 201),
            'api.kirim.id/v1/invoice/invoices/*' => Http::response(['ok' => true]),
        ]);

        $payment = $this->createPaymentFor(Enrollment::factory()->create());

        $sebelum = $this->jumlahKiriman();

        (new MarkExternalInvoicePaid($payment->id))->handle(app(InvoiceIssuer::class));

        $this->assertSame($sebelum, $this->jumlahKiriman());
    }

    /**
     * Berapa kali invoice dikirimkan ke pelanggannya sejauh ini.
     */
    private function jumlahKiriman(): int
    {
        return Http::recorded(
            fn ($request): bool => str_ends_with($request->url(), '/invoice/invoices/4321/send'),
        )->count();
    }
}
