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
 * Kode masuk lewat WhatsApp, pilihan kedua di layar dua faktor.
 *
 * Ini jalur masuk, sehingga yang dijaga paling ketat bukan kenyamanannya
 * melainkan pagarnya: siapa yang boleh memakainya, berapa kali boleh
 * salah, dan apakah kode bekas masih bisa dipakai lagi.
 */
class KodeMasukWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        Queue::fake();
    }

    private function owner(): User
    {
        return User::factory()->owner()->create(['phone' => '6281234567890']);
    }

    /**
     * Meniru keadaan setelah sandi benar tetapi dua faktor belum
     * dilewati — persis yang disimpan Fortify di sesi.
     */
    private function menungguDuaFaktor(User $user): void
    {
        $this->withSession(['login.id' => $user->getKey()]);
    }

    #[Test]
    public function owner_dapat_meminta_kode_lewat_whatsapp(): void
    {
        $user = $this->owner();
        $this->menungguDuaFaktor($user);

        $this->post(route('two-factor.whatsapp.send'))->assertSessionHas('success');

        Queue::assertPushed(
            SendWhatsApp::class,
            fn (SendWhatsApp $job): bool => $job->purpose === 'login.otp'
                && $job->to === '6281234567890',
        );
    }

    #[Test]
    public function kode_yang_benar_memasukkan_pengguna(): void
    {
        $user = $this->owner();
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($user);
        $this->menungguDuaFaktor($user);

        $this->post(route('two-factor.whatsapp.verify'), ['kode' => $kode])
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    /**
     * Pagar yang sebenarnya: kode bekas tidak boleh dipakai lagi. Pesan
     * WhatsApp bertahan di ponsel, dan ponsel berpindah tangan.
     */
    #[Test]
    public function kode_yang_sudah_terpakai_tidak_dapat_dipakai_lagi(): void
    {
        $user = $this->owner();
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($user);

        $this->menungguDuaFaktor($user);
        $this->post(route('two-factor.whatsapp.verify'), ['kode' => $kode]);
        $this->post(route('logout'));

        $this->menungguDuaFaktor($user);
        $this->post(route('two-factor.whatsapp.verify'), ['kode' => $kode])
            ->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    /**
     * Enam digit dapat ditebak habis oleh siapa pun yang sudah tahu
     * sandinya — dan yang punya sandi tetapi bukan pemilik nomor itulah
     * justru orang yang dihadang dua faktor.
     */
    #[Test]
    public function kode_hangus_setelah_tiga_kali_salah(): void
    {
        $user = $this->owner();
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($user);

        for ($i = 0; $i < 3; $i++) {
            $this->menungguDuaFaktor($user);
            $this->post(route('two-factor.whatsapp.verify'), ['kode' => '000000']);
        }

        $this->menungguDuaFaktor($user);
        $this->post(route('two-factor.whatsapp.verify'), ['kode' => $kode])
            ->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    #[Test]
    public function kode_kedaluwarsa_setelah_lima_menit(): void
    {
        $user = $this->owner();
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($user);

        $this->travel(KodeMasukWhatsApp::BERLAKU_DETIK + 1)->seconds();

        $this->menungguDuaFaktor($user);
        $this->post(route('two-factor.whatsapp.verify'), ['kode' => $kode])
            ->assertSessionHasErrors('kode');

        $this->assertGuest();
    }

    /**
     * Pagar terpenting. Tanpa penanda penantang di sesi, siapa pun yang
     * menebak kode enam digit dapat masuk sebagai siapa pun — tanpa
     * pernah tahu sandinya.
     */
    #[Test]
    public function tanpa_melewati_sandi_kode_tidak_berlaku(): void
    {
        $user = $this->owner();
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($user);

        // Tidak ada login.id di sesi: sandinya belum pernah diperiksa.
        $this->post(route('two-factor.whatsapp.verify'), ['kode' => $kode])
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    /**
     * Peserta dan mentor tidak memakai dua faktor; membuka jalur ini
     * bagi mereka hanya menambah pintu masuk tanpa ada yang
     * membutuhkannya.
     */
    #[Test]
    public function peserta_tidak_dapat_memakai_jalur_ini(): void
    {
        $peserta = User::factory()->participant()->create(['phone' => '6281234567890']);
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($peserta);

        $this->menungguDuaFaktor($peserta);
        $this->post(route('two-factor.whatsapp.verify'), ['kode' => $kode])
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    #[Test]
    public function akun_tanpa_nomor_diberi_tahu_alih_alih_diam(): void
    {
        $user = User::factory()->owner()->create(['phone' => null]);
        $this->menungguDuaFaktor($user);

        $this->post(route('two-factor.whatsapp.send'))->assertSessionHasErrors('wa');

        Queue::assertNotPushed(SendWhatsApp::class);
    }

    /**
     * Meminta kode baru HARUS mengirim pesan baru. Kunci idempotensinya
     * memuat kodenya sendiri, bukan hanya id pengguna.
     */
    #[Test]
    public function meminta_kode_lagi_mengirim_pesan_baru(): void
    {
        $user = $this->owner();

        $this->menungguDuaFaktor($user);
        $this->post(route('two-factor.whatsapp.send'));
        $this->menungguDuaFaktor($user);
        $this->post(route('two-factor.whatsapp.send'));

        Queue::assertPushed(SendWhatsApp::class, 2);
    }

    /**
     * Penanda penantang dibuang setelah berhasil, supaya layar dua
     * faktor tidak dapat diulang memakai sesi yang sama.
     *
     * Pemutaran ulang sesi di baris sebelahnya — pagar terhadap
     * pembajakan sesi — TIDAK tercakup tes mana pun. Uji HTTP Laravel
     * membangun sesi baru pada setiap permintaan, sehingga asersi
     * apa pun atas penanda sesi akan lulus baik kodenya ada maupun
     * tidak. Tes yang lulus tanpa memandang kodenya lebih buruk
     * daripada tidak ada tes: ia menimbulkan rasa aman yang palsu.
     */
    #[Test]
    public function penanda_penantang_dibuang_setelah_berhasil(): void
    {
        $user = $this->owner();
        $kode = app(KodeMasukWhatsApp::class)->terbitkan($user);

        $this->menungguDuaFaktor($user);
        $this->post(route('two-factor.whatsapp.verify'), ['kode' => $kode]);

        $this->assertNull(session('login.id'));
    }
}
