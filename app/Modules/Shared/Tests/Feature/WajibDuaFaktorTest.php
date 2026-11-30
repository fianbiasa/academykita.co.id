<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Tests\Feature;

use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Autentikasi dua faktor wajib bagi Owner dan Staf.
 *
 * Akun merekalah yang dapat melunasi tagihan, mencabut sertifikat,
 * membaca berkas identitas peserta, dan mengubah peran akun lain. Satu
 * kata sandi yang bocor sudah cukup untuk semua itu.
 */
class WajibDuaFaktorTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function staf_tanpa_dua_faktor_dialihkan_ke_halaman_keamanan(): void
    {
        $staff = User::factory()->staff()->withoutTwoFactor()->create();

        $this->actingAs($staff)
            ->get(route('admin.users.index'))
            ->assertRedirect(route('security.edit'));
    }

    #[Test]
    public function owner_tanpa_dua_faktor_dialihkan_juga(): void
    {
        $owner = User::factory()->owner()->withoutTwoFactor()->create();

        $this->actingAs($owner)
            ->get(route('admin.settings.index'))
            ->assertRedirect(route('security.edit'));
    }

    /**
     * Tanpa pengecualian ini, penggunanya terkunci di luar halaman yang
     * justru dipakai memasang 2FA-nya, dan tidak punya jalan keluar
     * selain lewat basis data.
     */
    #[Test]
    public function halaman_keamanan_tidak_memantul_kembali_ke_dirinya(): void
    {
        $staff = User::factory()->staff()->withoutTwoFactor()->create();

        /*
         * security.edit sendiri dijaga RequirePassword, jadi langkah
         * berikutnya adalah konfirmasi kata sandi — bukan security.edit
         * lagi. Itulah yang dibuktikan di sini: pengalihannya maju, tidak
         * berputar. Berputar berarti penggunanya terkunci di luar halaman
         * yang justru dipakai memasang 2FA-nya.
         */
        $this->actingAs($staff)
            ->get(route('security.edit'))
            ->assertRedirect(route('password.confirm'));
    }

    #[Test]
    public function konfirmasi_kata_sandi_tetap_terbuka_tanpa_dua_faktor(): void
    {
        $staff = User::factory()->staff()->withoutTwoFactor()->create();

        $this->actingAs($staff)
            ->get(route('password.confirm'))
            ->assertOk();
    }

    #[Test]
    public function halaman_keamanan_terbuka_setelah_kata_sandi_dikonfirmasi(): void
    {
        $staff = User::factory()->staff()->withoutTwoFactor()->create();

        $this->actingAs($staff)->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))
            ->assertOk();
    }

    #[Test]
    public function staf_dengan_dua_faktor_masuk_seperti_biasa(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('admin.enrollments.index'))
            ->assertOk();
    }

    /**
     * Memaksa seluruh peserta memasang aplikasi autentikator akan
     * menghalangi mereka mengikuti pelatihan yang sudah dibayar, dan akun
     * mereka tidak memegang kewenangan setara.
     */
    #[Test]
    public function peserta_dan_mentor_tidak_diwajibkan(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get(route('peserta.enrollments.index'))
            ->assertOk();

        $this->actingAs(User::factory()->mentor()->create())
            ->get(route('mentor.dashboard'))
            ->assertOk();
    }

    /**
     * Situsnya memang untuk umum; melempar Owner dari beranda tidak
     * menambah keamanan apa pun.
     */
    #[Test]
    public function halaman_publik_tetap_terbuka_bagi_staf_tanpa_dua_faktor(): void
    {
        $staff = User::factory()->staff()->withoutTwoFactor()->create();

        $this->actingAs($staff)->get(route('home'))->assertOk();
        $this->actingAs($staff)->get(route('schemes.index'))->assertOk();
    }
}
