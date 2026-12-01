<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Public;

use App\Modules\Billing\Models\Payment;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use App\Modules\Shared\Services\KodeMasukWhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pendaftaran pelatihan dalam satu halaman.
 *
 * Alur lamanya memutus orang tiga kali sebelum ia sempat membayar: login,
 * tembok verifikasi email, lalu halaman terpisah untuk berkas. Yang dijaga
 * di sini adalah bahwa ketiganya benar-benar hilang — DAN bahwa yang
 * menggantikannya tidak lebih longgar: nomor tetap harus terbukti sebelum
 * ada pendaftaran maupun tagihan yang terbit.
 */
class PendaftaranSatuHalamanTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = [
        'name' => 'Budi Santoso',
        'email' => 'budi@contoh.test',
        'phone' => '081234567890',
        'city' => 'Yogyakarta',
        'address' => 'Jl. Contoh No. 1',
        'password' => 'RahasiaKuat#2026',
        'password_confirmation' => 'RahasiaKuat#2026',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        Queue::fake();
    }

    private function batch(): Batch
    {
        return Batch::query()->get()->first(
            fn (Batch $batch): bool => $batch->status->acceptsRegistration(),
        ) ?? Batch::factory()->create();
    }

    // --- Langkah 1: data diri -------------------------------------------

    /**
     * Tembok pertama dari tiga. Menuntut login sebelum orang sempat
     * melihat apa yang diminta adalah satu-satunya tembok yang ia lihat
     * sebelum menyerah.
     */
    #[Test]
    public function halaman_pendaftaran_terbuka_tanpa_login(): void
    {
        $this->get(route('batches.register.form', $this->batch()))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/batches/daftar')
                ->where('langkah', 'data')
                ->etc());
    }

    #[Test]
    public function mengisi_data_membuat_akun_peserta_beserta_profilnya(): void
    {
        $this->post(route('batches.register.account', $this->batch()), self::DATA)
            ->assertRedirect();

        $user = User::where('email', 'budi@contoh.test')->sole();

        $this->assertTrue($user->isParticipant());
        // Nomor disimpan baku, bukan apa adanya dari formulir.
        $this->assertSame('6281234567890', $user->phone);
        $this->assertSame('Yogyakarta', $user->participantProfile?->city);
    }

    #[Test]
    public function kode_dikirim_ke_whatsapp_bukan_email(): void
    {
        $this->post(route('batches.register.account', $this->batch()), self::DATA);

        Queue::assertPushed(
            SendWhatsApp::class,
            fn (SendWhatsApp $job): bool => $job->to === '6281234567890',
        );
    }

    /**
     * Akun yang baru lahir BELUM terbukti milik siapa pun.
     */
    #[Test]
    public function akun_baru_belum_terverifikasi_dan_belum_masuk(): void
    {
        $this->post(route('batches.register.account', $this->batch()), self::DATA);

        $this->assertNull(User::sole()->phone_verified_at);
        $this->assertGuest();
    }

    #[Test]
    public function data_yang_tidak_sah_ditolak_tanpa_membuat_akun(): void
    {
        $this->post(route('batches.register.account', $this->batch()), [
            ...self::DATA,
            'phone' => '0215550123', // telepon rumah, bukan WhatsApp
        ])->assertSessionHasErrors('phone');

        $this->assertSame(0, User::where('email', 'budi@contoh.test')->count());
    }

    // --- Langkah 2: kode WhatsApp ---------------------------------------

    private function sampaiLangkahKode(Batch $batch): User
    {
        $this->post(route('batches.register.account', $batch), self::DATA);

        return User::where('email', 'budi@contoh.test')->sole();
    }

    #[Test]
    public function kode_yang_benar_menandai_nomor_dan_memasukkan_peserta(): void
    {
        $batch = $this->batch();
        $user = $this->sampaiLangkahKode($batch);
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($user);

        $this->post(route('batches.register.code', $batch), ['kode' => $kode])
            ->assertRedirect(route('batches.register.form', $batch));

        $this->assertNotNull($user->fresh()?->phone_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Pagar yang sebenarnya: kode yang salah tidak boleh memasukkan
     * siapa pun, dan tidak boleh menandai nomornya terbukti.
     */
    #[Test]
    public function kode_yang_salah_ditolak(): void
    {
        $batch = $this->batch();
        $user = $this->sampaiLangkahKode($batch);
        app(KodeMasukWhatsApp::class)->terbitkan($user);

        $this->post(route('batches.register.code', $batch), ['kode' => '000000'])
            ->assertSessionHasErrors('kode');

        $this->assertNull($user->fresh()?->phone_verified_at);
        $this->assertGuest();
    }

    /**
     * Tanpa sesi pendaftaran, kode milik siapa pun tidak berarti apa-apa.
     * Kalau tidak, id akun orang lain cukup ditebak untuk mencoba kodenya.
     */
    #[Test]
    public function kode_tanpa_sesi_pendaftaran_tidak_dapat_dipakai(): void
    {
        $batch = $this->batch();
        $korban = User::factory()->participant()->create();
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($korban);

        /*
         * Id korbannya ikut dikirim, persis seperti yang akan dicoba
         * penyerang. Dengan sesi sebagai satu-satunya sumber, nilai ini
         * tidak berarti apa pun; tanpa itu, menebak id sudah cukup untuk
         * mencoba kode orang lain.
         */
        $this->post(route('batches.register.code', $batch), [
            'kode' => $kode,
            'calon_id' => $korban->id,
        ])->assertRedirect(route('batches.register.form', $batch));

        $this->assertNull($korban->fresh()?->phone_verified_at);
        $this->assertGuest();
    }

    // --- Langkah 3: pembayaran ------------------------------------------

    #[Test]
    public function metode_pembayaran_mengikuti_yang_aktif_di_pengaturan(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get(route('batches.register.form', $this->batch()))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('langkah', 'bayar')
                ->where('metode.0.value', 'manual')
                ->etc());
    }

    #[Test]
    public function memilih_cara_bayar_menerbitkan_pendaftaran_dan_tagihan_sekaligus(): void
    {
        $batch = $this->batch();
        $user = User::factory()->participant()->create();

        $this->actingAs($user)
            ->post(route('batches.register.pay', $batch), ['metode' => 'manual'])
            ->assertRedirect();

        $enrollment = Enrollment::where('user_id', $user->id)->sole();

        /*
         * Langsung menunggu pembayaran, melewati pending_documents:
         * berkas dikumpulkan setelah peserta membayar. Pagarnya tidak
         * hilang — transisi Paid → Verified tetap menuntut berkas
         * lengkap dan disetujui.
         */
        $this->assertSame(EnrollmentStatus::PendingPayment, $enrollment->status);

        $payment = Payment::where('user_id', $user->id)->sole();
        $this->assertSame('manual', $payment->provider->value);
    }

    #[Test]
    public function cara_bayar_yang_tidak_aktif_ditolak(): void
    {
        $batch = $this->batch();

        $this->actingAs(User::factory()->participant()->create())
            ->post(route('batches.register.pay', $batch), ['metode' => 'duitku'])
            ->assertSessionHasErrors('metode');

        $this->assertSame(0, Enrollment::count());
    }

    /**
     * Uang tidak boleh bergerak atas nama akun yang kontaknya belum
     * terbukti.
     */
    #[Test]
    public function yang_belum_terverifikasi_tidak_dapat_menerbitkan_tagihan(): void
    {
        $belum = User::factory()->participant()->unverified()->create();

        $this->actingAs($belum)
            ->post(route('batches.register.pay', $this->batch()), ['metode' => 'manual'])
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(0, Enrollment::count());
    }

    /**
     * Nomor yang terbukti berlaku di seluruh area peserta, bukan hanya di
     * alur pendaftaran. Tanpa ini, peserta yang baru saja memverifikasi
     * nomornya tetap dihadang di halaman berikutnya.
     */
    #[Test]
    public function nomor_yang_terverifikasi_membuka_area_peserta(): void
    {
        $user = User::factory()->participant()->unverified()->create();
        $user->tandaiNomorTerverifikasi();

        $this->actingAs($user)->get(route('peserta.dashboard'))->assertOk();
    }
}
