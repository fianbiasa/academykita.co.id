<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Gambar pratinjau tautan.
 *
 * Sebelum pagar ini, TIDAK SATU PUN halaman terbit dengan og:image —
 * tautan yang dibagikan di WhatsApp, kanal utama penyebaran di Indonesia,
 * tampil sebagai baris teks polos tanpa gambar.
 */
class PratinjauTautanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function halaman_publik_membawa_og_image(): void
    {
        foreach ([route('home'), route('schemes.index'), route('blog.index')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('property="og:image"', false);
        }
    }

    /**
     * Alamatnya harus mutlak. Platform pratinjau mengambil gambarnya dari
     * servernya sendiri, bukan dari peramban pembaca, sehingga alamat
     * relatif tidak dapat diresolusi sama sekali.
     */
    #[Test]
    public function alamatnya_mutlak(): void
    {
        $this->get(route('home'))
            ->assertSee('property="og:image" content="'.url('/logo.png').'"', false);
    }
}
