<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Tests\Feature;

use App\Modules\Content\Models\ContactMessage;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Platform\Rules\TurnstileValid;
use App\Modules\Platform\Services\Turnstile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Penyaring bot Cloudflare Turnstile.
 *
 * Yang dijaga di sini bukan panggilan HTTP-nya, melainkan dua sifat
 * yang menentukan apakah fitur ini menolong atau justru melumpuhkan:
 * ia harus benar-benar menolak saat aktif, dan harus benar-benar diam
 * saat kuncinya belum dipasang.
 */
class TurnstileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    private function nyalakan(): void
    {
        $s = app(SettingStore::class);
        $s->set('integration.turnstile.enabled', '1');
        $s->set('integration.turnstile.site_key', '0x4AAAAAAAuji_site');
        $s->set('integration.turnstile.secret_key', '0x4AAAAAAAuji_secret');
    }

    /**
     * @return array<string, mixed>
     */
    private function isianKontak(array $tambahan = []): array
    {
        return [
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.test',
            'subject' => 'Tanya jadwal',
            'message' => 'Apakah batch AK3U bulan depan masih terbuka?',
            ...$tambahan,
        ];
    }

    // ---------------------------------------------------------- Sakelar

    /**
     * Sakelar menyala tetapi kunci kosong TIDAK boleh berarti aktif.
     *
     * Bila sebaliknya, Owner yang menekan "Aktif" sebelum menempelkan
     * kuncinya akan menutup seluruh jalur kontak, pendaftaran, dan kode
     * masuk sekaligus — dan pesan galatnya hanya berkata verifikasi
     * gagal, tanpa menunjuk sebabnya.
     */
    #[Test]
    public function tidak_aktif_selama_kuncinya_belum_lengkap(): void
    {
        $s = app(SettingStore::class);
        $s->set('integration.turnstile.enabled', '1');

        $this->assertFalse(app(Turnstile::class)->enabled());

        $s->set('integration.turnstile.site_key', '0x4AAAAAAAuji_site');

        $this->assertFalse(
            app(Turnstile::class)->enabled(),
            'Dianggap aktif padahal secret key masih kosong.',
        );
    }

    #[Test]
    public function aktif_ketika_sakelar_dan_kedua_kunci_terisi(): void
    {
        $this->nyalakan();

        $this->assertTrue(app(Turnstile::class)->enabled());
    }

    /**
     * Pagar yang menjaga agar fitur ini tidak merusak apa pun sebelum
     * dipasang: selama mati, tidak ada panggilan keluar sama sekali.
     */
    #[Test]
    public function saat_mati_formulir_berjalan_tanpa_memanggil_cloudflare(): void
    {
        Http::fake();

        $this->post(route('contact.store'), $this->isianKontak())
            ->assertSessionHasNoErrors();

        $this->assertSame(1, ContactMessage::count());
        Http::assertNothingSent();
    }

    // ------------------------------------------------- Formulir publik

    #[Test]
    public function kontak_ditolak_tanpa_token_saat_turnstile_aktif(): void
    {
        $this->nyalakan();
        Http::fake();

        $this->post(route('contact.store'), $this->isianKontak())
            ->assertSessionHasErrors(TurnstileValid::FIELD);

        $this->assertSame(0, ContactMessage::count());
    }

    #[Test]
    public function kontak_diterima_ketika_cloudflare_menyatakan_sah(): void
    {
        $this->nyalakan();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

        $this->post(route('contact.store'), $this->isianKontak([
            TurnstileValid::FIELD => 'token-dari-peramban',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(1, ContactMessage::count());
    }

    #[Test]
    public function kontak_ditolak_ketika_cloudflare_menyatakan_tidak_sah(): void
    {
        $this->nyalakan();
        Http::fake(['challenges.cloudflare.com/*' => Http::response([
            'success' => false,
            'error-codes' => ['invalid-input-response'],
        ])]);

        $this->post(route('contact.store'), $this->isianKontak([
            TurnstileValid::FIELD => 'token-palsu',
        ]))->assertSessionHasErrors(TurnstileValid::FIELD);

        $this->assertSame(0, ContactMessage::count());
    }

    /**
     * Cloudflare tidak terjangkau harus berarti DITOLAK.
     *
     * Memilih lolos saat pemeriksaan mati membuat penyaring ini dapat
     * dilumpuhkan siapa pun yang mampu mengganggu satu panggilan keluar
     * — dan justru pihak yang paling berniat menyalahgunakannya yang
     * paling mungkin melakukannya.
     */
    #[Test]
    public function ditolak_ketika_cloudflare_tidak_dapat_dihubungi(): void
    {
        $this->nyalakan();
        Http::fake(fn () => throw new \RuntimeException('jaringan putus'));

        $this->post(route('contact.store'), $this->isianKontak([
            TurnstileValid::FIELD => 'token-dari-peramban',
        ]))->assertSessionHasErrors(TurnstileValid::FIELD);

        $this->assertSame(0, ContactMessage::count());
    }

    /**
     * Pengiriman kode WhatsApp adalah titik termahal: satu penekanan
     * tombol berarti satu pesan berbayar terkirim.
     */
    #[Test]
    public function kirim_kode_whatsapp_ditolak_tanpa_token(): void
    {
        $this->nyalakan();
        Http::fake();

        $this->post(route('masuk.whatsapp.send'), ['phone' => '081234567890'])
            ->assertSessionHasErrors(TurnstileValid::FIELD);
    }

    #[Test]
    public function pendaftaran_akun_ditolak_tanpa_token(): void
    {
        $this->nyalakan();
        Http::fake();

        $this->post(route('register.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.test',
            'phone' => '081234567890',
            'city' => 'Yogyakarta',
            'address' => 'Jl. Contoh No. 1',
        ])->assertSessionHasErrors(TurnstileValid::FIELD);

        $this->assertDatabaseMissing('users', ['email' => 'budi@contoh.test']);
    }

    // ----------------------------------------------------- Kerahasiaan

    /**
     * Secret key tidak boleh ikut ke peramban.
     *
     * Site key memang dimaksudkan tampil di HTML; secret key yang bocor
     * membuat siapa pun dapat memverifikasi token atas nama KITA, dan
     * penyaring ini kehilangan seluruh artinya.
     */
    #[Test]
    public function hanya_site_key_yang_dikirim_ke_peramban(): void
    {
        $this->nyalakan();

        $jawaban = $this->get(route('contact.index'));

        $jawaban->assertSee('0x4AAAAAAAuji_site', false);
        $jawaban->assertDontSee('0x4AAAAAAAuji_secret', false);
    }

    #[Test]
    public function secret_key_dikirim_ke_cloudflare_bukan_tokennya_saja(): void
    {
        $this->nyalakan();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

        $this->post(route('contact.store'), $this->isianKontak([
            TurnstileValid::FIELD => 'token-dari-peramban',
        ]));

        Http::assertSent(function (Request $permintaan): bool {
            return $permintaan['secret'] === '0x4AAAAAAAuji_secret'
                && $permintaan['response'] === 'token-dari-peramban';
        });
    }
}
