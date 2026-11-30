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
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Gambar profil diambil dari Gravatar.
 */
class GravatarTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function url_dibentuk_dari_sha256_email(): void
    {
        $user = User::factory()->participant()->create(['email' => 'Budi@Contoh.test']);

        /*
         * Huruf besar dan spasi di tepi harus dinormalkan lebih dulu.
         * Gravatar membentuk hash-nya dari alamat huruf kecil tanpa spasi;
         * tanpa normalisasi, pengguna yang mengetik emailnya dengan huruf
         * besar tidak akan pernah menemukan avatarnya sendiri.
         */
        $hash = hash('sha256', 'budi@contoh.test');

        $this->assertSame(
            "https://www.gravatar.com/avatar/{$hash}?s=160&d=404",
            $user->gravatarUrl(),
        );
    }

    /**
     * `d=404` membuat Gravatar membalas 404 untuk alamat yang belum
     * terdaftar, sehingga komponen Avatar jatuh ke inisial bermerek kita.
     * Nilai lain seperti `mp` mengembalikan siluet generik dan inisial itu
     * tidak akan pernah terlihat.
     */
    #[Test]
    public function memakai_d_404_agar_jatuh_ke_inisial(): void
    {
        $this->assertStringContainsString(
            'd=404',
            User::factory()->participant()->create()->gravatarUrl(),
        );
    }

    #[Test]
    public function ukuran_dapat_diminta(): void
    {
        $this->assertStringContainsString(
            's=48',
            User::factory()->participant()->create()->gravatarUrl(48),
        );
    }

    #[Test]
    public function berkas_yang_diunggah_mengalahkan_gravatar(): void
    {
        $user = User::factory()->participant()->create(['avatar_path' => 'avatar/budi.jpg']);

        $this->assertSame('/storage/avatar/budi.jpg', $user->avatar);
    }

    /**
     * Prop `auth.user` dikirim ke setiap halaman area kerja, dan komponen
     * avatarnya membaca `user.avatar` dari sana. Tanpa atribut ini ikut
     * terserialkan, avatarnya tidak pernah sampai ke peramban — persis
     * keadaan sebelum perubahan ini.
     */
    #[Test]
    public function avatar_ikut_terkirim_pada_prop_auth(): void
    {
        $user = User::factory()->participant()->create(['email' => 'rina@contoh.test']);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where(
                'auth.user.avatar',
                'https://www.gravatar.com/avatar/'.hash('sha256', 'rina@contoh.test').'?s=160&d=404',
            ));
    }
}
