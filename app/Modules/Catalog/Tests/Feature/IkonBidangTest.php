<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Tests\Feature;

use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ikon bidang pelatihan sampai ke beranda, dan sampai SEGERA.
 *
 * Dua kegagalan terpisah pernah menghasilkan gejala yang sama persis —
 * staf mengganti ikon, halaman admin berkata tersimpan, beranda tetap
 * sama, dan tidak ada galat di mana pun.
 *
 * Yang pertama: beranda memilih ikonnya dari tabel slug yang ditulis
 * keras dan tidak pernah membaca kolom `icon` sama sekali. Yang kedua:
 * daftar bidang disimpan di cache selama satu jam tanpa ada yang
 * mengosongkannya ketika bidangnya disunting.
 */
class IkonBidangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function nama_ikon_yang_tersimpan_dikirim_ke_beranda(): void
    {
        TrainingField::factory()->create([
            'name' => 'Bidang Migas',
            'slug' => 'bidang-migas',
            'icon' => 'fuel',
            'is_published' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('fields.0.icon', 'fuel')
                ->etc());
    }

    #[Test]
    public function mengganti_ikon_langsung_terlihat_di_beranda(): void
    {
        $bidang = TrainingField::factory()->create([
            'slug' => 'bidang-uji',
            'icon' => 'hard-hat',
            'is_published' => true,
        ]);

        // Permintaan pertama menghangatkan cache beranda.
        $this->get('/')
            ->assertInertia(fn ($page) => $page->where('fields.0.icon', 'hard-hat')->etc());

        $bidang->update(['icon' => 'brick-wall']);

        /*
         * Tanpa pengosongan cache di model, asersi ini masih membaca
         * 'hard-hat' sampai satu jam berlalu — dan staf menyimpulkan
         * bahwa penggantian ikon tidak berfungsi.
         */
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('fields.0.icon', 'brick-wall')->etc());
    }

    #[Test]
    public function bidang_tanpa_ikon_tetap_dikirim_tanpa_merusak_beranda(): void
    {
        TrainingField::factory()->create([
            'slug' => 'bidang-tanpa-ikon',
            'icon' => null,
            'is_published' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('fields.0.icon', null)->etc());
    }

    #[Test]
    public function bidang_baru_mengubah_hitungan_di_beranda(): void
    {
        $this->get('/')
            ->assertInertia(fn ($page) => $page->where('stats.fields', 0)->etc());

        TrainingField::factory()->create(['is_published' => true]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('stats.fields', 1)->etc());
    }
}
