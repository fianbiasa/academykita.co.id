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
 * Autentikasi dua faktor bersifat opsional.
 *
 * Fiturnya tetap tersedia di /settings/security — bersama passkey — dan
 * siapa pun boleh mengaktifkannya. Yang tidak ada adalah pemaksaannya:
 * akun tanpa 2FA tetap dapat membuka area kerjanya.
 *
 * Berkas ini menggantikan WajibDuaFaktorTest. Tanpa penggantinya, tidak
 * ada apa pun yang menahan pemaksaan itu dipasang kembali tanpa sengaja —
 * dan akibatnya baru terasa di produksi, ketika staf yang belum memasang
 * autentikator tiba-tiba terkunci di luar pekerjaannya.
 */
class DuaFaktorOpsionalTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function staf_tanpa_dua_faktor_tetap_dapat_membuka_area_kerja(): void
    {
        $staff = User::factory()->staff()->create();

        $this->assertNull($staff->two_factor_confirmed_at);

        $this->actingAs($staff)
            ->get(route('admin.enrollments.index'))
            ->assertOk();
    }

    #[Test]
    public function owner_tanpa_dua_faktor_tetap_dapat_membuka_pengaturan(): void
    {
        $owner = User::factory()->owner()->create();

        $this->assertNull($owner->two_factor_confirmed_at);

        $this->actingAs($owner)
            ->get(route('admin.settings.index'))
            ->assertOk();
    }

    /**
     * Peserta dan mentor tidak pernah diwajibkan, dan tetap tidak.
     */
    #[Test]
    public function peserta_dan_mentor_tidak_terpengaruh(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get(route('peserta.enrollments.index'))
            ->assertOk();

        $this->actingAs(User::factory()->mentor()->create())
            ->get(route('mentor.dashboard'))
            ->assertOk();
    }

    /**
     * Opsional bukan berarti dilepas: halaman pemasangannya harus tetap
     * dapat dibuka, karena di situlah staf yang ingin memakainya pergi.
     */
    #[Test]
    public function halaman_keamanan_tetap_dapat_dibuka(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))
            ->assertOk();
    }

    /**
     * Staf yang memang sudah memasang 2FA tidak ikut terganggu.
     */
    #[Test]
    public function staf_dengan_dua_faktor_masuk_seperti_biasa(): void
    {
        $this->actingAs(User::factory()->staff()->withTwoFactor()->create())
            ->get(route('admin.enrollments.index'))
            ->assertOk();
    }
}
