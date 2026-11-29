<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Platform\Models\Setting;
use App\Modules\Shared\Models\User;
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
}
