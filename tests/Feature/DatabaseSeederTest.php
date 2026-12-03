<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Catalog\Database\Seeders\TrainingCatalogSeeder;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\Faq;
use App\Modules\Content\Models\MenuLink;
use App\Modules\Content\Models\Page;
use App\Modules\Platform\Models\Setting;
use App\Modules\Shared\Models\User;
use Database\Seeders\IsiBawaanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * `php artisan db:seed --force` adalah langkah pemasangan di produksi.
 *
 * Dua seeder di dalamnya membuat akun berkata sandi seragam dan konten
 * karangan. KitaPersonnelSeeder menolak lingkungan produksi dengan
 * melempar pengecualian, sehingga memanggilnya tanpa syarat membuat
 * seluruh perintah gagal di tengah jalan — setelah sebagian data
 * tersimpan. Tes ini menjaga agar pemasangan tidak pernah kembali ke
 * keadaan itu.
 */
class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function penyemaian_produksi_berhasil_tanpa_membuat_akun(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        // Persis perintah yang dijalankan saat pemasangan.
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame(0, User::count(), 'Akun berkata sandi seragam tersemai di produksi.');
        $this->assertGreaterThan(0, Setting::count());
        $this->assertGreaterThan(0, TrainingScheme::count());
    }

    /**
     * Penjagaannya harus berupa syarat lingkungan, bukan seeder yang
     * memang tidak pernah berjalan di mana pun.
     */
    #[Test]
    public function penyemaian_pengembangan_tetap_membuat_personel(): void
    {
        $this->artisan('db:seed')->assertSuccessful();

        $this->assertGreaterThan(0, User::count());
    }

    /**
     * Kontrak yang dipegang deploy.sh.
     *
     * IsiBawaanSeeder berjalan pada SETIAP deploy. Bila salah satu
     * anggotanya menimpa, maka pengaturan, halaman hukum, dan jawaban
     * FAQ yang sudah disunting KITA kembali ke naskah bawaan diam-diam
     * setiap kali seseorang menekan deploy — tanpa galat, dan tidak ada
     * yang menghubungkan kedua peristiwa itu.
     */
    #[Test]
    public function isi_bawaan_tidak_pernah_menimpa_suntingan_owner(): void
    {
        $this->seed(IsiBawaanSeeder::class);

        $pengaturan = Setting::where('is_secret', false)->firstOrFail();
        $pengaturan->update(['value' => 'nilai-dari-owner']);

        $halaman = Page::firstOrFail();
        $halaman->update(['content' => '<p>Naskah hasil suntingan KITA.</p>']);

        $faq = Faq::firstOrFail();
        $faq->update(['answer' => 'Jawaban hasil suntingan KITA.']);

        $menu = MenuLink::firstOrFail();
        $menu->update(['sort_order' => 777, 'is_published' => false]);

        $this->seed(IsiBawaanSeeder::class);

        $this->assertSame('nilai-dari-owner', $pengaturan->fresh()->value);
        $this->assertSame('<p>Naskah hasil suntingan KITA.</p>', $halaman->fresh()->content);
        $this->assertSame('Jawaban hasil suntingan KITA.', $faq->fresh()->answer);
        $this->assertSame(777, $menu->fresh()->sort_order, 'Susunan menu kembali ke bawaan setiap deploy.');
        $this->assertFalse($menu->fresh()->is_published);
    }

    /**
     * Katalog pelatihan TIDAK boleh ikut ditanam saat deploy.
     *
     * TrainingCatalogSeeder memakai updateOrCreate: nama, slug, metode
     * pelaksanaan, masa berlaku, tanda unggulan, urutan, dan status
     * terbit setiap skema kembali ke nilai di dalam kode. Itu terjadi di
     * produksi pada 2 Desember 2026, 46 menit sesudah skema terakhir
     * disunting lewat halaman admin.
     *
     * Tes ini gagal begitu seseorang menambahkan seeder katalog ke
     * IsiBawaanSeeder, atau mengembalikan deploy.sh ke `db:seed` polos.
     */
    #[Test]
    public function isi_bawaan_tidak_menyentuh_katalog_pelatihan(): void
    {
        $this->seed(IsiBawaanSeeder::class);
        $this->seed(TrainingCatalogSeeder::class);

        $skema = TrainingScheme::firstOrFail();
        $skema->update([
            'name' => 'Nama Yang Diubah Owner',
            'delivery_modes' => ['online'],
            'certificate_validity_months' => 24,
            'is_published' => false,
        ]);

        $this->seed(IsiBawaanSeeder::class);

        $sesudah = $skema->fresh();
        $this->assertSame('Nama Yang Diubah Owner', $sesudah->name);
        $this->assertSame(['online'], $sesudah->delivery_modes);
        $this->assertSame(24, $sesudah->certificate_validity_months);
        $this->assertFalse($sesudah->is_published);
    }
}
