<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Admin;

use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Unggahan gambar dari dalam editor kaya.
 *
 * Satu-satunya jalur di aplikasi ini yang membuat pengguna dapat
 * menitipkan berkas ke disk publik tanpa melalui sebuah formulir sumber
 * daya. Haknya karena itu diuji selengkap formulir biasa.
 */
class UnggahGambarEditorTest extends TestCase
{
    use RefreshDatabase;

    /*
     * Setiap tes di kelas ini memalsukan disk `public`, termasuk yang
     * hanya menguji penolakan. Tanpa itu, satu pagar yang jebol akan
     * menuliskan berkas sungguhan ke storage/app/public saat suite
     * berjalan — dan itu sempat terjadi.
     */
    private function gambar(): UploadedFile
    {
        return UploadedFile::fake()->image('foto.jpg', 1200, 675);
    }

    #[Test]
    public function tamu_dialihkan_ke_halaman_masuk(): void
    {
        Storage::fake('public');

        $this->post(route('admin.editor.image'), ['gambar' => $this->gambar()])
            ->assertRedirect(route('login'));
    }

    /**
     * Peserta memegang akun yang paling banyak jumlahnya. Tanpa pagar
     * peran, siapa pun yang terdaftar dapat menumpangkan berkas ke disk
     * publik situs ini.
     */
    #[Test]
    public function peserta_ditolak(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->participant()->create())
            ->post(route('admin.editor.image'), ['gambar' => $this->gambar()])
            ->assertForbidden();

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    #[Test]
    public function mentor_ditolak(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->mentor()->create())
            ->post(route('admin.editor.image'), ['gambar' => $this->gambar()])
            ->assertForbidden();

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    #[Test]
    public function staf_mengunggah_gambar_dan_menerima_path_relatif(): void
    {
        /*
         * Alamat disk-nya dipasang mutlak, persis seperti di produksi
         * (`filesystems.disks.public.url` = APP_URL . '/storage'). Tanpa
         * itu Storage::fake memberi path relatif dengan sendirinya, dan
         * ujinya tetap hijau walau controllernya mengembalikan URL
         * lengkap berikut nama domainnya.
         */
        Storage::fake('public', ['url' => 'https://academykita.co.id/storage']);

        $jawaban = $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.editor.image'), ['gambar' => $this->gambar()])
            ->assertOk()
            ->assertJsonStructure(['url', 'width', 'height']);

        $url = $jawaban->json('url');

        /*
         * Path relatif, bukan URL mutlak: isi editor disimpan apa adanya
         * ke basis data, dan nama domain yang ikut tertulis di sana
         * membuat seluruh gambar rusak begitu situsnya pindah domain.
         */
        $this->assertStringStartsWith('/storage/editor/', $url);
        $this->assertStringNotContainsString('http', $url);

        /*
         * Ukuran asli ikut dikirim supaya <img> dapat diberi width dan
         * height. Tanpa keduanya, gambar yang dimuat malas menggeser
         * teks di bawahnya begitu selesai dimuat.
         */
        $this->assertSame(1200, $jawaban->json('width'));
        $this->assertSame(675, $jawaban->json('height'));

        Storage::disk('public')->assertExists(
            str_replace('/storage/', '', $url),
        );
    }

    #[Test]
    public function owner_mengunggah_gambar(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.editor.image'), ['gambar' => $this->gambar()])
            ->assertOk();
    }

    #[Test]
    public function permintaan_tanpa_berkas_ditolak(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.editor.image'), [])
            ->assertSessionHasErrors(['gambar' => 'Kolom gambar wajib diisi.']);
    }

    /**
     * SVG adalah dokumen XML yang dapat memuat skrip. Aturan `mimes`
     * menolaknya meskipun ekstensinya diganti, karena isinya yang
     * diperiksa.
     */
    #[Test]
    public function berkas_svg_ditolak(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.editor.image'), [
                'gambar' => UploadedFile::fake()->createWithContent(
                    'gambar.svg',
                    '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
                ),
            ])
            ->assertSessionHasErrors('gambar');

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    #[Test]
    public function berkas_bukan_gambar_ditolak(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.editor.image'), [
                'gambar' => UploadedFile::fake()->create('daftar.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('gambar');

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    #[Test]
    public function berkas_lebih_dari_3_mb_ditolak(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.editor.image'), [
                'gambar' => UploadedFile::fake()->image('besar.jpg')->size(3073),
            ])
            ->assertSessionHasErrors('gambar');

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    /**
     * Nama berkas dari pengunggah tidak pernah dipakai apa adanya. Nama
     * yang memuat "../" atau titik ganda dapat menuliskan berkas di luar
     * direktori yang dimaksud.
     */
    #[Test]
    public function nama_berkas_asli_tidak_dipakai(): void
    {
        Storage::fake('public');

        $url = $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.editor.image'), [
                'gambar' => UploadedFile::fake()->image('../../rahasia.jpg', 10, 10),
            ])
            ->assertOk()
            ->json('url');

        $this->assertStringNotContainsString('rahasia', $url);
        $this->assertStringNotContainsString('..', $url);
    }
}
