<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Content\Models\Post;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

/**
 * Awalan alamat berkas unggahan tidak boleh ditulis keras.
 *
 * `/storage` bertabrakan dengan direktori `storage/` milik Laravel di
 * akar proyek. Sebagian hosting menolak alamat itu di tingkat server —
 * 403 untuk SELURUH isinya, termasuk berkas yang tidak ada, dan tidak
 * ada aturan .htaccess yang dapat membatalkannya. Itu terjadi di
 * produksi: gambar yang diunggah staf tidak pernah tampil, sementara
 * berkas yang sama terbuka normal lewat alamat lain.
 *
 * Satu-satunya jalan keluar adalah mengganti awalannya — dan itu
 * mustahil ketika awalan itu tersebar di dua puluh berkas. Tes ini
 * menjaga agar tidak tersebar lagi.
 */
class AlamatMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function awalan_mengikuti_pengaturan_disk(): void
    {
        config(['filesystems.disks.public.url' => '/media']);

        $this->assertSame('/media/skema/a.png', media_url('skema/a.png'));
    }

    #[Test]
    public function path_kosong_menghasilkan_null(): void
    {
        $this->assertNull(media_url(null));
        $this->assertNull(media_url(''));
    }

    /**
     * Garis miring ganda memecahkan alamatnya di sebagian server.
     */
    #[Test]
    public function tidak_menghasilkan_garis_miring_ganda(): void
    {
        config(['filesystems.disks.public.url' => '/media/']);

        $this->assertSame('/media/skema/a.png', media_url('/skema/a.png'));
    }

    /**
     * Pagar yang sebenarnya: mengganti awalan di pengaturan harus
     * mengubah alamat yang BENAR-BENAR dikirim ke peramban, bukan hanya
     * keluaran helper-nya.
     */
    #[Test]
    public function mengganti_awalan_mengubah_alamat_yang_dikirim(): void
    {
        config(['filesystems.disks.public.url' => '/media']);

        Post::factory()->create([
            'slug' => 'uji-media',
            'cover_path' => 'artikel/sampul.jpg',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $this->get('/blog/uji-media')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('mediaBase', '/media'));
    }

    #[Test]
    public function avatar_pengguna_memakai_awalan_yang_sama(): void
    {
        config(['filesystems.disks.public.url' => '/media']);

        $user = User::factory()->create(['avatar_path' => 'avatar/budi.jpg']);

        $this->assertSame('/media/avatar/budi.jpg', $user->append('avatar')->avatar);
    }

    /**
     * Tidak ada awalan `/storage/` yang ditulis keras di sisi klien.
     *
     * Berkas di `resources/js/routes/` dikecualikan: isinya dibangkitkan
     * Wayfinder dari daftar route Laravel, bukan ditulis tangan.
     */
    #[Test]
    public function awalan_tidak_ditulis_keras_di_sisi_klien(): void
    {
        $pelanggaran = [];

        $berkas = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(resource_path('js'), RecursiveDirectoryIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($berkas as $file) {
            if (! in_array($file->getExtension(), ['ts', 'tsx'], true)) {
                continue;
            }

            $path = $file->getPathname();

            if (str_contains($path, '/routes/') || str_ends_with($path, 'lib/media.ts')) {
                continue;
            }

            if (str_contains((string) file_get_contents($path), '/storage/')) {
                $pelanggaran[] = str_replace(resource_path('js').'/', '', $path);
            }
        }

        $this->assertSame([], $pelanggaran, sprintf(
            "Awalan /storage/ ditulis keras di: %s.\nPakai mediaUrl() dari @/lib/media.",
            implode(', ', $pelanggaran),
        ));
    }
}
