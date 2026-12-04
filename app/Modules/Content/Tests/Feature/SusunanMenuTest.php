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
use Illuminate\Support\Facades\Cache;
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
                ->where('menu.primary.2.href', route('pages.show', 'fasilitas-pelatihan', absolute: false))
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

    /* ------------------------------------------------ MENU BERTINGKAT */

    #[Test]
    public function tautan_anak_muncul_sebagai_submenu_bukan_sebagai_item_baris_utama(): void
    {
        $tentang = $this->bawaanUtama('nav.about');

        MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'parent_id' => $tentang->id,
            'label' => 'Fasilitas',
            'url' => '/fasilitas',
            'sort_order' => 10,
        ]);

        $utama = $this->menuUtama();

        /*
         * Sepuluh, bukan sebelas. Seluruh gunanya mengelompokkan adalah
         * menambah tautan TANPA memanjangkan baris menu utama; bila
         * anaknya tetap ikut berbaris di atas, tidak ada yang dihemat.
         */
        $this->assertCount(10, $utama);
        $this->assertSame('Tentang', $utama[8]['label']);
        $this->assertCount(1, $utama[8]['children']);
        $this->assertSame('Fasilitas', $utama[8]['children'][0]['label']);
        $this->assertSame('/fasilitas', $utama[8]['children'][0]['href']);
    }

    #[Test]
    public function submenu_dari_induk_yang_disembunyikan_tidak_naik_ke_baris_menu_utama(): void
    {
        $tentang = $this->bawaanUtama('nav.about');

        MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'parent_id' => $tentang->id,
            'label' => 'Fasilitas',
            'url' => '/fasilitas',
        ]);

        $tentang->update(['is_published' => false]);

        $utama = $this->menuUtama();

        $this->assertCount(9, $utama);
        $this->assertNotContains('Fasilitas', array_column($utama, 'label'));
    }

    #[Test]
    public function induk_yang_tujuannya_lenyap_bertahan_sebagai_kepala_kelompok_bersama_isinya(): void
    {
        /*
         * Dibuang utuh seperti tautan rusak tanpa anak, satu nama route
         * yang dihapus dari kode akan menyembunyikan seluruh isi
         * submenunya sekaligus — tanpa satu pun tanda di situs bahwa
         * tautan-tautan itu pernah ada.
         */
        $induk = MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'label' => 'Kelompok',
            'route_name' => 'route.yang.sudah.tidak.ada',
            'url' => null,
            'sort_order' => 5,
        ]);

        MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'parent_id' => $induk->id,
            'label' => 'Masih Sehat',
            'url' => '/sehat',
        ]);

        $utama = $this->menuUtama();

        $this->assertCount(11, $utama);
        $this->assertSame('Kelompok', $utama[0]['label']);
        $this->assertNull($utama[0]['href']);
        $this->assertCount(1, $utama[0]['children']);
        $this->assertSame('/sehat', $utama[0]['children'][0]['href']);
    }

    #[Test]
    public function induk_rusak_yang_isinya_ikut_rusak_dibuang_seluruhnya(): void
    {
        $induk = MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'label' => 'Kelompok',
            'route_name' => 'route.yang.sudah.tidak.ada',
            'url' => null,
            'sort_order' => 5,
        ]);

        MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'parent_id' => $induk->id,
            'label' => 'Ikut Rusak',
            'route_name' => 'route.lain.yang.tidak.ada',
            'url' => null,
        ]);

        $this->assertCount(10, $this->menuUtama());
    }

    #[Test]
    public function tautan_bawaan_dapat_dikelompokkan_ke_dalam_submenu(): void
    {
        /*
         * Justru inilah bentuk yang dicari: Pengajar, Mitra, dan Galeri
         * ketiganya bawaan, dan mengelompokkan merekalah yang membuat
         * baris menu utama berhenti memanjang.
         */
        $tentang = $this->bawaanUtama('nav.about');
        $galeri = $this->bawaanUtama('nav.gallery');

        $this->actingAs(User::factory()->staff()->create())
            ->put("/admin/menu/{$galeri->id}", [
                'location' => MenuLocation::Primary->value,
                'parent_id' => $tentang->id,
                'is_published' => true,
                'sort_order' => 10,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $galeri->refresh();

        $this->assertSame($tentang->id, $galeri->parent_id);
        /* Tujuan dan label bawaan tetap milik sistem. */
        $this->assertSame('gallery.index', $galeri->route_name);
        $this->assertNull($galeri->label);

        $utama = $this->menuUtama();

        $this->assertCount(9, $utama);
        $this->assertSame('Galeri', $utama[7]['children'][0]['label']);
    }

    #[Test]
    public function tempat_tautan_anak_mengikuti_induknya_meski_formulir_mengirim_yang_lain(): void
    {
        $tentang = $this->bawaanUtama('nav.about');

        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/menu', [
                /* Sengaja berbeda dari tempat induknya. */
                'location' => MenuLocation::FooterQuick->value,
                'parent_id' => $tentang->id,
                'label' => 'Fasilitas',
                'url' => '/fasilitas',
                'is_published' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $anak = MenuLink::where('label', 'Fasilitas')->sole();

        /*
         * MenuSitus hanya menempelkan anak pada induk yang sekolom
         * dengannya. Tempat yang dibiarkan berbeda membuat tautan ini
         * tersimpan rapi di basis data namun tidak pernah tergambar di
         * satu pun halaman.
         */
        $this->assertSame(MenuLocation::Primary, $anak->location);
    }

    #[Test]
    public function induk_yang_masih_berisi_submenu_tidak_dapat_dipindah_ke_kaki_halaman(): void
    {
        $tentang = $this->bawaanUtama('nav.about');

        MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'parent_id' => $tentang->id,
            'label' => 'Fasilitas',
            'url' => '/fasilitas',
        ]);

        $this->actingAs(User::factory()->staff()->create())
            ->put("/admin/menu/{$tentang->id}", [
                'location' => MenuLocation::FooterQuick->value,
                'parent_id' => '',
                'is_published' => true,
                'sort_order' => 10,
            ])
            ->assertSessionHasErrors('location');

        $this->assertSame(MenuLocation::Primary, $tentang->fresh()->location);
    }

    #[Test]
    public function menu_dikunci_dua_tingkat(): void
    {
        $tentang = $this->bawaanUtama('nav.about');

        $anak = MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'parent_id' => $tentang->id,
            'label' => 'Fasilitas',
            'url' => '/fasilitas',
        ]);

        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/menu', [
                'location' => MenuLocation::Primary->value,
                'parent_id' => $anak->id,
                'label' => 'Cucu',
                'url' => '/cucu',
                'is_published' => true,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->assertDatabaseMissing('menu_links', ['label' => 'Cucu']);
    }

    #[Test]
    public function tautan_tidak_dapat_menjadi_induk_dirinya_sendiri(): void
    {
        /*
         * Tautan yang menjadi induk dirinya sendiri membuat penyusunan
         * menu berputar tanpa ujung — dan menu itu dirakit di SETIAP
         * halaman publik.
         */
        $tautan = MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'label' => 'Berputar',
            'url' => '/berputar',
        ]);

        $this->actingAs(User::factory()->staff()->create())
            ->put("/admin/menu/{$tautan->id}", [
                'location' => MenuLocation::Primary->value,
                'parent_id' => $tautan->id,
                'label' => 'Berputar',
                'url' => '/berputar',
                'is_published' => true,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->assertNull($tautan->fresh()->parent_id);
    }

    #[Test]
    public function kaki_halaman_menolak_submenu(): void
    {
        $kaki = MenuLink::where('location', MenuLocation::FooterQuick)
            ->orderBy('sort_order')
            ->firstOrFail();

        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/menu', [
                'location' => MenuLocation::FooterQuick->value,
                'parent_id' => $kaki->id,
                'label' => 'Tersembunyi',
                'url' => '/tersembunyi',
                'is_published' => true,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->assertDatabaseMissing('menu_links', ['label' => 'Tersembunyi']);
    }

    #[Test]
    public function tautan_yang_menaungi_submenu_tidak_dapat_diselipkan_ke_submenu_lain(): void
    {
        $tentang = $this->bawaanUtama('nav.about');
        $blog = $this->bawaanUtama('nav.blog');

        MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'parent_id' => $blog->id,
            'label' => 'Arsip',
            'url' => '/arsip',
        ]);

        $this->actingAs(User::factory()->staff()->create())
            ->put("/admin/menu/{$blog->id}", [
                'location' => MenuLocation::Primary->value,
                'parent_id' => $tentang->id,
                'is_published' => true,
                'sort_order' => 70,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->assertNull($blog->fresh()->parent_id);
    }

    #[Test]
    public function induk_yang_masih_berisi_submenu_tidak_dapat_dihapus(): void
    {
        $induk = MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'label' => 'Kelompok',
            'url' => '/kelompok',
        ]);

        $anak = MenuLink::factory()->create([
            'location' => MenuLocation::Primary,
            'parent_id' => $induk->id,
            'label' => 'Isi',
            'url' => '/isi',
        ]);

        $this->actingAs(User::factory()->staff()->create())
            ->delete("/admin/menu/{$induk->id}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertModelExists($induk);
        $this->assertModelExists($anak);
    }

    /* ---------------------------------------------- SERET DAN URUTKAN */

    #[Test]
    public function menyusun_ulang_menyimpan_urutan_baru_dan_situs_langsung_mengikuti(): void
    {
        /* Menu masuk tembolok lebih dulu, persis seperti di produksi. */
        $this->get('/')->assertOk();

        $utama = MenuLink::where('location', MenuLocation::Primary)
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->pluck('id')
            ->all();

        /* Kontak, yang paling buncit, diseret ke paling depan. */
        $urutanBaru = [array_pop($utama), ...$utama];

        $this->actingAs(User::factory()->staff()->create())
            ->put('/admin/menu/urutan', ['ids' => $urutanBaru])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(10, MenuLink::findOrFail($urutanBaru[0])->sort_order);
        $this->assertSame(100, MenuLink::findOrFail($urutanBaru[9])->sort_order);

        $this->assertSame('Kontak', $this->menuUtama()[0]['label']);
    }

    #[Test]
    public function penyusunan_ulang_menolak_kiriman_yang_mencampur_dua_kelompok(): void
    {
        /*
         * Antarmukanya memang tidak pernah mengirim yang seperti ini,
         * tetapi permintaan yang disusun tangan bisa — dan kiriman
         * campuran menomori ulang dua kelompok sekaligus dengan angka
         * yang saling bertabrakan.
         */
        $utama = MenuLink::where('location', MenuLocation::Primary)->orderBy('sort_order')->firstOrFail();
        $kaki = MenuLink::where('location', MenuLocation::FooterQuick)->orderBy('sort_order')->firstOrFail();

        $this->actingAs(User::factory()->staff()->create())
            ->put('/admin/menu/urutan', ['ids' => [$kaki->id, $utama->id]])
            ->assertSessionHasErrors('ids');

        $this->assertSame(10, $utama->fresh()->sort_order);
        $this->assertSame(10, $kaki->fresh()->sort_order);
    }

    #[Test]
    public function penyemaian_ulang_mengosongkan_cache_menu(): void
    {
        /*
         * Isi menu disimpan dengan rememberForever, dan BENTUKNYA
         * ditentukan kode yang ikut berganti pada setiap deploy. Entri
         * yang ditulis kode lama lalu dibaca kode baru menyajikan
         * bentuk yang tidak lagi dikenali layout — di bawah ini entri
         * lama itu ditiru persis: tanpa kunci `children`, seperti
         * seluruh isi cache produksi sesaat sebelum submenu ada.
         *
         * MenuBawaanSeeder berjalan tanpa syarat pada setiap deploy,
         * jadi di sinilah jendela itu ditutup.
         */
        Cache::forever('menu.situs.id', [
            'primary' => [['id' => 1, 'label' => 'Bentuk Lama', 'href' => '/lama']],
            'footerQuick' => [],
            'footerInfo' => [],
        ]);

        $this->seed(MenuBawaanSeeder::class);

        $utama = $this->menuUtama();

        $this->assertCount(10, $utama);
        $this->assertSame('Beranda', $utama[0]['label']);
        $this->assertArrayHasKey('children', $utama[0]);
    }

    #[Test]
    public function alamat_menu_tidak_membawa_skema_maupun_nama_host(): void
    {
        /*
         * Cache menu berlaku selamanya dan dipakai ulang untuk SELURUH
         * pengunjung, sedangkan `route()` absolut memotret asal
         * permintaan yang kebetulan mengisi cache itu. Permintaan di
         * bawah ini datang lewat http dan dari nama host yang lain —
         * persis perayap yang menyentuh http://www. di produksi pada 4
         * Desember 2026, yang membekukan "http://..." di seluruh menu
         * dan membuat peramban pengunjung berikutnya memblokir setiap
         * klik sebagai mixed content.
         */
        $this->get('http://lain.invalid/')->assertOk();

        $menu = $this->get('https://www.academykita.co.id/')
            ->assertOk()
            ->viewData('page')['props']['menu'];

        $alamat = [];

        foreach ($menu as $tempat) {
            foreach ($tempat as $item) {
                $alamat[] = $item['href'];

                foreach ($item['children'] ?? [] as $anak) {
                    $alamat[] = $anak['href'];
                }
            }
        }

        $this->assertNotEmpty($alamat);

        foreach (array_filter($alamat) as $satu) {
            $this->assertStringStartsWith('/', $satu);
            $this->assertStringNotContainsString('://', $satu);
        }
    }

    /**
     * Satu tautan bawaan menu utama, dicari lewat kunci terjemahannya.
     */
    private function bawaanUtama(string $kunciTerjemahan): MenuLink
    {
        return MenuLink::where('location', MenuLocation::Primary)
            ->where('translation_key', $kunciTerjemahan)
            ->sole();
    }

    /**
     * Isi menu utama yang benar-benar dikirim ke situs publik.
     *
     * @return list<array<string, mixed>>
     */
    private function menuUtama(): array
    {
        return $this->get('/')->assertOk()->viewData('page')['props']['menu']['primary'];
    }
}
