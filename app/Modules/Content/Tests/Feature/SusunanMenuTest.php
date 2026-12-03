<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Tests\Feature;

use App\Modules\Content\Database\Seeders\MenuBawaanSeeder;
use App\Modules\Content\Enums\MenuLocation;
use App\Modules\Content\Models\MenuLink;
use App\Modules\Content\Models\Page;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Susunan menu situs publik.
 *
 * Yang dijaga paling ketat ada dua. Pertama, MenuBawaanSeeder berjalan
 * pada SETIAP deploy — bila ia menimpa, susunan yang baru diatur staf
 * kembali ke bawaan diam-diam setiap kali seseorang menekan deploy.
 * Kedua, tautan yang tujuannya lenyap tidak boleh merobohkan situs:
 * menu ini dirender di setiap halaman publik, sehingga satu route yang
 * dibuang dari kode akan menjatuhkan seluruh situs, bukan satu halaman.
 */
class SusunanMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->seed(MenuBawaanSeeder::class);
    }

    #[Test]
    public function menu_bawaan_mereproduksi_susunan_yang_dulu_ditulis_keras(): void
    {
        $this->assertSame(10, MenuLink::where('location', MenuLocation::Primary)->count());
        $this->assertSame(5, MenuLink::where('location', MenuLocation::FooterQuick)->count());
        $this->assertSame(8, MenuLink::where('location', MenuLocation::FooterInfo)->count());

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('menu.primary', 10)
                ->where('menu.primary.0.label', 'Beranda')
                ->where('menu.primary.7.label', 'Galeri')
                ->has('menu.footerQuick', 5)
                ->has('menu.footerInfo', 8)
                ->etc());
    }

    #[Test]
    public function penyemaian_ulang_tidak_menimpa_susunan_yang_diatur_staf(): void
    {
        /*
         * Inilah kontrak yang membuat seeder ini boleh ikut dalam
         * IsiBawaanSeeder. Deploy memanggilnya setiap kali.
         */
        $beranda = MenuLink::where('translation_key', 'nav.home')
            ->where('location', MenuLocation::Primary)
            ->firstOrFail();

        $beranda->update(['sort_order' => 999, 'is_published' => false]);

        $this->seed(MenuBawaanSeeder::class);

        $beranda->refresh();
        $this->assertSame(999, $beranda->sort_order);
        $this->assertFalse($beranda->is_published);
        $this->assertSame(10, MenuLink::where('location', MenuLocation::Primary)->count());
    }

    #[Test]
    public function staf_menempatkan_halaman_statis_ke_menu_dan_ia_muncul_di_situs(): void
    {
        $halaman = Page::create([
            'title' => 'Fasilitas Pelatihan',
            'slug' => 'fasilitas-pelatihan',
            'content' => '<p>Isi.</p>',
            'status' => 'published',
        ]);

        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/menu', [
                'location' => MenuLocation::Primary->value,
                'label' => 'Fasilitas',
                'page_id' => $halaman->id,
                'sort_order' => 25,
                'is_published' => true,
            ])
            ->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('menu.primary', 11)
                /*
                 * Urutan 25 menempatkannya di antara item bawaan ke-2
                 * (20) dan ke-3 (30) — bukan ditempelkan di ujung.
                 * "Meletakkan posisi" memang itu yang diminta.
                 */
                ->where('menu.primary.2.label', 'Fasilitas')
                ->where('menu.primary.2.href', route('pages.show', 'fasilitas-pelatihan'))
                ->etc());
    }

    #[Test]
    public function menu_yang_baru_disimpan_langsung_terlihat_meski_dicache(): void
    {
        $this->get('/')->assertOk();

        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/menu', [
                'location' => MenuLocation::Primary->value,
                'label' => 'Tautan Baru',
                'url' => '/sesuatu',
                'is_published' => true,
            ])
            ->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('menu.primary', 11)->etc());
    }

    #[Test]
    public function tautan_yang_disembunyikan_tidak_dikirim_ke_situs(): void
    {
        MenuLink::where('translation_key', 'nav.blog')
            ->where('location', MenuLocation::Primary)
            ->update(['is_published' => false]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('menu.primary', 9)->etc());
    }

    #[Test]
    public function tautan_yang_tujuannya_lenyap_dibuang_tanpa_merobohkan_situs(): void
    {
        /*
         * Nama route yang tersimpan dapat lenyap ketika route-nya
         * dibuang dari kode. Dibiarkan lolos, route() melempar
         * pengecualian — dan menu ini ada di SETIAP halaman publik.
         */
        MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'route_name' => 'route.yang.sudah.tidak.ada',
            'label' => null,
            'url' => null,
            'sort_order' => 5,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('menu.primary', 10)->etc());
    }

    #[Test]
    public function tautan_ke_halaman_yang_dihapus_ikut_hilang_dari_menu(): void
    {
        $halaman = Page::create([
            'title' => 'Sementara',
            'slug' => 'sementara',
            'content' => '<p>Isi.</p>',
            'status' => 'published',
        ]);

        MenuLink::factory()->keHalaman($halaman->id)->create([
            'location' => MenuLocation::Primary,
            'label' => 'Sementara',
            'sort_order' => 5,
        ]);

        $this->get('/')
            ->assertInertia(fn ($page) => $page->has('menu.primary', 11)->etc());

        $halaman->delete();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('menu.primary', 10)->etc());
    }

    #[Test]
    public function label_tautan_bawaan_mengikuti_bahasa_situs(): void
    {
        $this->get('/?lang=en');

        $this->withSession(['locale' => 'en'])
            ->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('menu.primary.0.label', 'Home')
                ->etc());
    }

    #[Test]
    public function tautan_bawaan_tidak_dapat_dihapus(): void
    {
        $bawaan = MenuLink::where('is_system', true)->firstOrFail();

        $this->actingAs(User::factory()->staff()->create())
            ->delete("/admin/menu/{$bawaan->id}")
            ->assertForbidden();

        $this->assertModelExists($bawaan);
    }

    #[Test]
    public function tautan_kustom_dapat_dihapus(): void
    {
        $kustom = MenuLink::factory()->create(['location' => MenuLocation::Primary]);

        $this->actingAs(User::factory()->staff()->create())
            ->delete("/admin/menu/{$kustom->id}")
            ->assertRedirect();

        $this->assertModelMissing($kustom);
    }

    #[Test]
    public function tautan_kustom_wajib_punya_tepat_satu_tujuan(): void
    {
        $staf = User::factory()->staff()->create();
        $halaman = Page::create([
            'title' => 'Ada', 'slug' => 'ada', 'content' => '<p>x</p>', 'status' => 'published',
        ]);

        // Tidak satu pun tujuan terisi.
        $this->actingAs($staf)
            ->post('/admin/menu', [
                'location' => MenuLocation::Primary->value,
                'label' => 'Tanpa tujuan',
            ])
            ->assertSessionHasErrors('url');

        // Kedua tujuan terisi sekaligus.
        $this->actingAs($staf)
            ->post('/admin/menu', [
                'location' => MenuLocation::Primary->value,
                'label' => 'Dua tujuan',
                'page_id' => $halaman->id,
                'url' => '/juga-ini',
            ])
            ->assertSessionHasErrors('page_id');

        $this->assertSame(0, MenuLink::where('is_system', false)->count());
    }

    #[Test]
    public function menyunting_tautan_bawaan_tidak_mengubah_tujuannya(): void
    {
        $beranda = MenuLink::where('translation_key', 'nav.home')
            ->where('location', MenuLocation::Primary)
            ->firstOrFail();

        $this->actingAs(User::factory()->staff()->create())
            ->put("/admin/menu/{$beranda->id}", [
                'location' => MenuLocation::Primary->value,
                'sort_order' => 1,
                'is_published' => true,
                // Dikirim, tetapi harus diabaikan.
                'label' => 'Dibajak',
                'url' => 'https://contoh.invalid',
            ])
            ->assertRedirect();

        $beranda->refresh();
        $this->assertSame('home', $beranda->route_name);
        $this->assertNull($beranda->url);
        $this->assertNull($beranda->label);
        $this->assertSame(1, $beranda->sort_order);
    }

    #[Test]
    public function peserta_tidak_dapat_membuka_susunan_menu(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get('/admin/menu')
            ->assertForbidden();
    }

    #[Test]
    public function layar_susunan_menu_merender_komponennya(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get('/admin/menu')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/menu/index')
                ->has('links', 23)
                ->has('locations', 3));
    }
}
