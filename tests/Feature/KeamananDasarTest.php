<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pagar keamanan tingkat permintaan.
 *
 * Dua hal yang ditemukan saat audit dan tidak pernah ada sebelumnya:
 * header keamanan, dan batas laju pada dua endpoint yang mengirim email
 * atas permintaan tamu.
 */
class KeamananDasarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('akun-email:register|127.0.0.1');
        RateLimiter::clear('akun-email:forgot-password|127.0.0.1');
    }

    // --- Header keamanan ------------------------------------------------------

    /**
     * Tanpa X-Frame-Options, halaman area kerja dapat disematkan di situs
     * lain, dan staf yang mengira menekan tombol di sana sebenarnya menekan
     * tombol di panel admin KITA.
     */
    #[Test]
    public function halaman_publik_membawa_header_keamanan(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    /**
     * HSTS membuat peramban menaikkan sendiri alamat http:// situs ini
     * menjadi https:// sebelum permintaannya berangkat. Tanpa itu,
     * alamat http yang terlanjur tersimpan di sebuah cache menjadi
     * mixed content yang diblokir diam-diam — persis yang mematikan
     * seluruh menu situs pada 4 Desember 2026.
     */
    #[Test]
    public function permintaan_https_membawa_komitmen_https(): void
    {
        $this->get('https://www.academykita.co.id/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    /**
     * Mengirimkannya lewat http dilarang spesifikasinya, dan
     * pengembangan berjalan di atas http — sekali terkirim, komitmennya
     * tidak dapat ditarik kembali dari peramban yang menyimpannya.
     */
    #[Test]
    public function permintaan_http_tidak_membawanya(): void
    {
        $this->get('http://lain.invalid/')
            ->assertOk()
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    #[Test]
    public function halaman_area_kerja_juga_membawanya(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    // --- Batas laju -----------------------------------------------------------

    /**
     * Pendaftaran mengirim email verifikasi lewat kirim.id setiap kali
     * dipanggil, dan membuat baris pengguna. Tanpa batas laju, satu skrip
     * dapat menghabiskan kuota kirim lembaga sekaligus mengotori basis data.
     *
     * Yang diuji adalah SIFATNYA, bukan angka persisnya: ada batas, dan
     * permintaan yang ditolak tidak meninggalkan apa pun. Angka persisnya
     * milik ThrottleRequests bawaan Laravel — memakunya di sini hanya
     * membuat tes patah saat Laravel menggesernya satu.
     */
    #[Test]
    public function pendaftaran_dibatasi_lajunya(): void
    {
        Queue::fake();

        $ditolakPada = null;

        for ($i = 1; $i <= 12; $i++) {
            $status = $this->post('/register', [
                'name' => "Orang {$i}",
                'email' => "orang{$i}@contoh.test",
                'phone' => '081234567890',
                'city' => 'Yogyakarta',
                'address' => 'Jl. Contoh No. 1',
                'password' => 'KataSandi#2026',
                'password_confirmation' => 'KataSandi#2026',
            ])->getStatusCode();

            if ($status === 429) {
                $ditolakPada = $i;
                break;
            }
        }

        $this->assertNotNull($ditolakPada, 'Pendaftaran tidak pernah dibatasi lajunya.');
        $this->assertLessThanOrEqual(10, $ditolakPada, 'Batasnya terlalu longgar untuk menahan skrip.');

        // Permintaan yang ditolak tidak boleh menyisakan apa pun.
        $this->assertDatabaseMissing('users', ['email' => "orang{$ditolakPada}@contoh.test"]);
    }

    /**
     * Lupa kata sandi dibatasi lebih ketat karena alamat tujuannya
     * ditentukan pemanggil.
     *
     * Laravel sendiri sudah menahan permintaan berulang untuk alamat yang
     * SAMA (config auth.passwords.users.throttle = 60 detik). Yang tidak
     * ditahannya adalah permintaan beruntun untuk alamat BERBEDA — dan
     * itulah yang dicegah batas per-IP ini.
     */
    #[Test]
    public function lupa_kata_sandi_dibatasi_lebih_ketat(): void
    {
        Queue::fake();

        $pengguna = User::factory()->participant()->count(12)->create();
        $ditolak = false;

        foreach ($pengguna as $orang) {
            if ($this->post('/forgot-password', ['email' => $orang->email])->getStatusCode() === 429) {
                $ditolak = true;
                break;
            }
        }

        $this->assertTrue($ditolak, 'Permintaan reset untuk banyak alamat berbeda tidak pernah dibatasi.');
    }

    /**
     * Batasnya hanya untuk POST. Membuka halaman daftar berkali-kali —
     * yang dilakukan pengunjung biasa — tidak boleh ikut tercekik.
     */
    #[Test]
    public function membuka_halaman_daftar_tidak_dibatasi(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->get('/register')->assertOk();
        }
    }
}
