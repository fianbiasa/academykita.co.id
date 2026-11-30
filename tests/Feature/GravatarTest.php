<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Platform\Contracts\AvatarResolver;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Gambar profil diambil dari Gravatar — tetapi hanya bila memang ada.
 *
 * Rancangan pertama menyerahkan pemeriksaan itu kepada peramban lewat
 * `d=404`. Hasilnya bekerja tetapi menembakkan dua permintaan gagal pada
 * setiap muat halaman, untuk hampir semua pengguna. Pagar di berkas ini
 * menjaga agar pemeriksaannya tetap di server.
 */
class GravatarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        /*
         * Gravatar dimatikan untuk seluruh suite — lihat phpunit.xml —
         * supaya tes lain tidak menembak gravatar.com sungguhan. Berkas
         * inilah yang memang mengujinya, jadi di sini ia dinyalakan
         * kembali dan permintaannya dipalsukan tiap tes.
         */
        config(['services.gravatar.enabled' => true]);
        $this->app->forgetInstance(AvatarResolver::class);
    }

    private function hashDari(string $email): string
    {
        return hash('sha256', $email);
    }

    /**
     * Menghitung permintaan ke gravatar.com saja.
     *
     * Bukan Http::assertSentCount(). Http::fake() ikut menangkap panggilan
     * Inertia ke dev server Vite (`__inertia_ssr`) ketika dev server-nya
     * kebetulan hidup, sehingga jumlahnya berubah-ubah mengikuti keadaan
     * mesin yang menjalankan — bukan mengikuti kode yang diuji.
     */
    private function jumlahPermintaanGravatar(): int
    {
        $jumlah = 0;

        Http::recorded(function ($request) use (&$jumlah): bool {
            if (str_contains($request->url(), 'gravatar.com')) {
                $jumlah++;
            }

            return true;
        });

        return $jumlah;
    }

    #[Test]
    public function alamat_dengan_gravatar_mendapat_url_ber_sha256(): void
    {
        Http::fake(['www.gravatar.com/*' => Http::response('', 200)]);

        $user = User::factory()->participant()->create(['email' => 'Budi@Contoh.test']);

        /*
         * Huruf besar dan spasi tepi dinormalkan lebih dulu. Gravatar
         * membentuk hash-nya dari alamat huruf kecil; tanpa normalisasi,
         * pengguna yang mengetik emailnya dengan huruf besar tidak akan
         * pernah menemukan avatarnya sendiri.
         */
        $hash = $this->hashDari('budi@contoh.test');

        $this->assertSame(
            "https://www.gravatar.com/avatar/{$hash}?s=160&d=404",
            $user->avatar,
        );
    }

    /**
     * Inti perubahan ini. Alamat tanpa Gravatar tidak boleh menghasilkan
     * URL apa pun — sebuah URL yang pasti 404 berarti satu permintaan
     * gagal di peramban, pada setiap muat halaman, untuk hampir semua
     * pengguna.
     */
    #[Test]
    public function alamat_tanpa_gravatar_tidak_menghasilkan_url(): void
    {
        Http::fake(['www.gravatar.com/*' => Http::response('', 404)]);

        $user = User::factory()->participant()->create();

        $this->assertNull($user->avatar);
    }

    /**
     * Pemeriksaan hanya boleh sekali per alamat. Tanpa cache, setiap
     * render avatar menjadi satu permintaan keluar — justru beban yang
     * hendak dihilangkan.
     */
    #[Test]
    public function keberadaannya_hanya_diperiksa_sekali(): void
    {
        Http::fake(['www.gravatar.com/*' => Http::response('', 200)]);

        $user = User::factory()->participant()->create();

        $user->avatar;
        $user->refresh()->avatar;
        $user->refresh()->avatar;

        $this->assertSame(1, $this->jumlahPermintaanGravatar());
    }

    /**
     * Gravatar tidak boleh menjatuhkan atau menahan satu halaman pun.
     */
    #[Test]
    public function kegagalan_jaringan_dibaca_sebagai_tidak_punya_gravatar(): void
    {
        Http::fake(fn () => throw new \RuntimeException('jaringan putus'));

        $this->assertNull(User::factory()->participant()->create()->avatar);
    }

    #[Test]
    public function berkas_yang_diunggah_mengalahkan_gravatar(): void
    {
        Http::fake();

        $user = User::factory()->participant()->create(['avatar_path' => 'avatar/budi.jpg']);

        $this->assertSame('/storage/avatar/budi.jpg', $user->avatar);
        $this->assertSame(0, $this->jumlahPermintaanGravatar());
    }

    #[Test]
    public function avatar_ikut_terkirim_pada_prop_auth(): void
    {
        Http::fake(['www.gravatar.com/*' => Http::response('', 200)]);

        $user = User::factory()->participant()->create(['email' => 'rina@contoh.test']);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where(
                'auth.user.avatar',
                'https://www.gravatar.com/avatar/'.$this->hashDari('rina@contoh.test').'?s=160&d=404',
            ));
    }

    /**
     * Halaman daftar pengguna berisi dua puluh baris tidak boleh
     * menembakkan dua puluh permintaan ke gravatar.com. Itulah sebabnya
     * atributnya tidak dipasang di `$appends`.
     */
    #[Test]
    public function daftar_pengguna_tidak_memeriksa_gravatar_setiap_baris(): void
    {
        Http::fake(['www.gravatar.com/*' => Http::response('', 404)]);

        User::factory()->participant()->count(5)->create();
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->get(route('admin.users.index'))->assertOk();

        // Satu-satunya pemeriksaan adalah untuk Owner yang sedang masuk.
        $this->assertSame(1, $this->jumlahPermintaanGravatar());
    }
}
