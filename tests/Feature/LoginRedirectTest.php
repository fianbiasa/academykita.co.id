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
 * Tombol "Masuk untuk Mendaftar" di halaman batch.
 *
 * Tombol itu menjanjikan pengunjung kembali ke batch yang sedang
 * dilihatnya. Parameter ?redirect= dulu ditulis di tautannya tetapi tidak
 * pernah dibaca siapa pun, sehingga pengunjung mendarat di dasbor dan
 * harus mencari sendiri batch tadi.
 */
class LoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function pengunjung_kembali_ke_halaman_asal_setelah_masuk(): void
    {
        $user = User::factory()->participant()->create();

        $this->get('/login?redirect=/jadwal/K3U-2026-01');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(url('/jadwal/K3U-2026-01'));
    }

    /**
     * Halaman login tidak boleh menjadi batu loncatan ke situs lain.
     */
    #[Test]
    public function alamat_luar_diabaikan(): void
    {
        $user = User::factory()->participant()->create();

        $this->get('/login?redirect=https://situs-lain.test/phishing');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');
    }

    /**
     * "//situs-lain.test" adalah URL absolut meski diawali garis miring.
     */
    #[Test]
    public function alamat_berawalan_garis_miring_ganda_diabaikan(): void
    {
        $user = User::factory()->participant()->create();

        $this->get('/login?redirect=//situs-lain.test/phishing');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');
    }
}
