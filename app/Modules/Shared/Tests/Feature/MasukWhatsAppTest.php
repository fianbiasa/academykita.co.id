<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Tests\Feature;

use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Shared\Models\User;
use App\Modules\Shared\Services\KodeMasukWhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Masuk dengan kode WhatsApp, tanpa kata sandi.
 *
 * Ini jalan masuk tanpa sandi, jadi yang dijaga bukan kemudahannya
 * melainkan batasnya: siapa yang boleh memakainya, dan apa yang terjadi
 * pada kode yang salah, kedaluwarsa, atau milik orang lain.
 */
class MasukWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private const NOMOR = '081234567890';

    private const BAKU = '6281234567890';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        Queue::fake();
    }

    private function peserta(): User
    {
        return User::factory()->participant()->create(['phone' => self::BAKU]);
    }

    private function mintaKode(string $nomor = self::NOMOR): void
    {
        $this->post(route('masuk.whatsapp.send'), ['phone' => $nomor]);
    }

    // --- Pengiriman kode ------------------------------------------------

    /**
     * Akun yang dibuatkan staf tetap dapat masuk.
     *
     * Manajemen Akun, pendaftaran manual, dan impor CSV dulu menyimpan
     * nomor apa adanya, sehingga peserta yang dibuatkan staf hidup
     * sebagai `08…` sementara pencarian ini mencari `628…`. Nomornya
     * tidak pernah ketemu, dan — karena jawabannya sengaja sama bagi
     * nomor terdaftar maupun tidak — layarnya tetap menyatakan kodenya
     * sudah dikirim. Sekarang model yang membakukannya saat ditulis.
     */
    #[Test]
    public function akun_yang_nomornya_diketik_staf_tetap_ditemukan(): void
    {
        $peserta = User::factory()->participant()->create(['phone' => self::NOMOR]);

        $this->assertSame(self::BAKU, $peserta->refresh()->phone);

        $this->mintaKode();

        Queue::assertPushed(
            SendWhatsApp::class,
            fn (SendWhatsApp $job): bool => $job->to === self::BAKU,
        );
    }

    /**
     * Akun yang sudah dihapus tidak boleh tetap bisa masuk hanya karena
     * nomornya masih hidup di ponsel pemiliknya.
     */
    #[Test]
    public function akun_yang_dihapus_tidak_dikirimi_kode(): void
    {
        $this->peserta()->delete();

        $this->mintaKode();

        Queue::assertNothingPushed();
    }

    #[Test]
    public function peserta_menerima_kode_di_nomornya(): void
    {
        $this->peserta();

        $this->mintaKode();

        Queue::assertPushed(
            SendWhatsApp::class,
            fn (SendWhatsApp $job): bool => $job->to === self::BAKU,
        );
    }

    /**
     * Nomor yang diketik bebas bentuknya; yang dicari tetap satu nomor
     * baku. Tanpa ini, peserta yang mendaftar dengan `0812…` tidak dapat
     * masuk ketika mengetik `+62 812-…`.
     */
    #[Test]
    public function bentuk_nomor_apa_pun_menemukan_akun_yang_sama(): void
    {
        $this->peserta();

        $this->mintaKode('+62 812-3456-7890');

        Queue::assertPushed(SendWhatsApp::class);
    }

    /**
     * Pagar privasi. Jawaban yang berbeda mengubah halaman ini menjadi
     * alat memeriksa nomor siapa saja yang pernah ikut pelatihan di sini.
     */
    #[Test]
    public function nomor_asing_dijawab_sama_persis_tanpa_mengirim_apa_pun(): void
    {
        $terdaftar = $this->get(route('masuk.whatsapp'));
        $this->peserta();

        $this->mintaKode();
        $jawabanTerdaftar = $this->get(route('masuk.whatsapp'))->getStatusCode();

        $this->flushSession();
        $this->mintaKode('081999999999');

        $this->assertSame($jawabanTerdaftar, $this->get(route('masuk.whatsapp'))->getStatusCode());
        $this->assertSame(200, $terdaftar->getStatusCode());
        Queue::assertPushed(SendWhatsApp::class, 1);
    }

    /**
     * Pagar terpenting di berkas ini.
     *
     * Pemilik dan staf memegang kendali atas uang serta data seluruh
     * peserta. Jalan masuk berbasis kode bagi mereka berarti satu nomor
     * yang dibajak melewati sandi DAN dua faktor sekaligus.
     */
    #[Test]
    public function pemilik_dan_staf_tidak_dapat_memakai_jalan_ini(): void
    {
        foreach (['owner', 'staff'] as $peran) {
            User::factory()->{$peran}()->create(['phone' => self::BAKU]);

            $this->mintaKode();

            Queue::assertNothingPushed();
            $this->flushSession();
        }
    }

    #[Test]
    public function akun_yang_dinonaktifkan_tidak_dikirimi_kode(): void
    {
        User::factory()->participant()->create([
            'phone' => self::BAKU,
            'is_active' => false,
        ]);

        $this->mintaKode();

        Queue::assertNothingPushed();
    }

    #[Test]
    public function nomor_yang_tidak_sah_ditolak_di_validasi(): void
    {
        $this->post(route('masuk.whatsapp.send'), ['phone' => '0215550123'])
            ->assertSessionHasErrors('phone');

        Queue::assertNothingPushed();
    }

    // --- Pemakaian kode -------------------------------------------------

    #[Test]
    public function kode_yang_benar_memasukkan_peserta(): void
    {
        $peserta = $this->peserta();
        $this->mintaKode();
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($peserta);

        $this->post(route('masuk.whatsapp.verify'), ['kode' => $kode])
            ->assertRedirect(route('peserta.dashboard'));

        $this->assertAuthenticatedAs($peserta);
    }

    /**
     * Kode yang cocok ADALAH bukti nomornya. Peserta lama yang mendaftar
     * lewat halaman daftar biasa belum pernah membuktikannya.
     */
    #[Test]
    public function kode_yang_benar_sekaligus_membuktikan_nomornya(): void
    {
        $peserta = $this->peserta();
        $this->assertNull($peserta->phone_verified_at);

        $this->mintaKode();
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($peserta);
        $this->post(route('masuk.whatsapp.verify'), ['kode' => $kode]);

        $this->assertNotNull($peserta->fresh()?->phone_verified_at);
    }

    #[Test]
    public function kode_yang_salah_tidak_memasukkan_siapa_pun(): void
    {
        $peserta = $this->peserta();
        $this->mintaKode();
        app(KodeMasukWhatsApp::class)->terbitkan($peserta);

        $this->post(route('masuk.whatsapp.verify'), ['kode' => '000000'])
            ->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    /**
     * Tanpa sesi, kode milik siapa pun tidak berarti apa-apa — kalau
     * tidak, id akun orang lain cukup ditebak untuk mencoba kodenya.
     */
    #[Test]
    public function kode_tanpa_sesi_tidak_dapat_dipakai(): void
    {
        $korban = $this->peserta();
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($korban);

        $this->post(route('masuk.whatsapp.verify'), [
            'kode' => $kode,
            'user_id' => $korban->id,
        ])->assertRedirect(route('masuk.whatsapp'));

        $this->assertGuest();
    }

    /**
     * Lima menit itu cukup lama untuk staf menonaktifkan sebuah akun.
     * Kode yang terlanjur terkirim tidak boleh tetap membuka pintunya.
     */
    #[Test]
    public function akun_yang_dinonaktifkan_setelah_kode_terkirim_tetap_ditolak(): void
    {
        $peserta = $this->peserta();
        $this->mintaKode();
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($peserta);

        $peserta->update(['is_active' => false]);

        $this->post(route('masuk.whatsapp.verify'), ['kode' => $kode])
            ->assertRedirect(route('masuk.whatsapp'));

        $this->assertGuest();
    }

    #[Test]
    public function kode_hanya_dapat_dipakai_sekali(): void
    {
        $peserta = $this->peserta();
        $this->mintaKode();
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($peserta);

        $this->post(route('masuk.whatsapp.verify'), ['kode' => $kode]);
        $this->post(route('logout'));

        $this->post(route('masuk.whatsapp.verify'), ['kode' => $kode])
            ->assertRedirect(route('masuk.whatsapp'));

        $this->assertGuest();
    }
}
