<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Console;

use App\Console\Commands\PurgeOrphanedEditorImages;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\Event\Models\Event;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\Lesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;
use Tests\TestCase;

/**
 * Pembersih gambar editor yang tidak dirujuk isi mana pun.
 *
 * Perintah ini MENGHAPUS berkas, jadi yang paling penting diuji bukan
 * bahwa ia membuang yang yatim, melainkan bahwa ia TIDAK membuang yang
 * masih dipakai. Satu kolom yang luput dari daftarnya cukup untuk
 * melubangi gambar di seluruh halaman yang memuatnya.
 */
class PurgeOrphanedEditorImagesTest extends TestCase
{
    use RefreshDatabase;

    private const YATIM = 'editor/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.png';

    private const DIPAKAI = 'editor/bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb.png';

    /**
     * Menaruh berkas di disk dengan usia tertentu.
     */
    private function berkas(string $path, int $umurJam = 48): void
    {
        Storage::disk('public')->put($path, 'isi-gambar');

        touch(
            Storage::disk('public')->path($path),
            now()->subHours($umurJam)->getTimestamp(),
        );
    }

    #[Test]
    public function berkas_yang_tidak_dirujuk_dihapus(): void
    {
        Storage::fake('public');
        $this->berkas(self::YATIM);

        $this->artisan('editor:purge-images')
            ->expectsOutputToContain('1 berkas dihapus.')
            ->assertSuccessful();

        Storage::disk('public')->assertMissing(self::YATIM);
    }

    /**
     * @return array<string, array{callable(string): void}>
     */
    public static function kolomHtml(): array
    {
        return [
            'artikel' => [fn (string $html) => Post::factory()->create(['content' => $html])],
            'halaman statis' => [fn (string $html) => Page::factory()->create(['content' => $html])],
            'pelajaran' => [fn (string $html) => Lesson::factory()->create(['content' => $html])],
            'kelas' => [fn (string $html) => Course::factory()->create(['description' => $html])],
            'acara' => [fn (string $html) => Event::factory()->create(['description' => $html])],
            'skema' => [fn (string $html) => TrainingScheme::factory()->create(['description' => $html])],
        ];
    }

    /**
     * Pagar yang sebenarnya. Satu kasus untuk tiap kolom yang memakai
     * editor kaya: kolom yang lupa didaftarkan di perintahnya akan
     * menggagalkan tesnya di sini, bukan menghapus gambar di produksi.
     *
     * @param  callable(string): void  $buatIsi
     */
    #[Test]
    #[DataProvider('kolomHtml')]
    public function berkas_yang_dirujuk_tidak_dihapus(callable $buatIsi): void
    {
        Storage::fake('public');
        $this->berkas(self::DIPAKAI);

        $buatIsi('<p>Lihat</p><img src="/storage/'.self::DIPAKAI.'" alt="x">');

        $this->artisan('editor:purge-images')
            ->expectsOutputToContain('Tidak ada gambar yatim.')
            ->assertSuccessful();

        Storage::disk('public')->assertExists(self::DIPAKAI);
    }

    /**
     * Baris yang terhapus lunak masih dapat dipulihkan, sehingga
     * gambarnya belum yatim. Eloquent menyembunyikan baris itu lewat
     * global scope — perintahnya membaca dengan query builder justru
     * supaya tetap melihatnya.
     */
    #[Test]
    public function berkas_milik_artikel_terhapus_lunak_tidak_dihapus(): void
    {
        Storage::fake('public');
        $this->berkas(self::DIPAKAI);

        Post::factory()
            ->create(['content' => '<img src="/storage/'.self::DIPAKAI.'" alt="x">'])
            ->delete();

        $this->artisan('editor:purge-images')->assertSuccessful();

        Storage::disk('public')->assertExists(self::DIPAKAI);
    }

    /**
     * Isi yang ditulis sebelum unggahan beralih ke path relatif masih
     * menyimpan URL lengkap berikut nama domainnya.
     */
    #[Test]
    public function rujukan_berupa_url_mutlak_tetap_dikenali(): void
    {
        Storage::fake('public');
        $this->berkas(self::DIPAKAI);

        Post::factory()->create([
            'content' => '<img src="https://academykita.co.id/storage/'.self::DIPAKAI.'" alt="x">',
        ]);

        $this->artisan('editor:purge-images')->assertSuccessful();

        Storage::disk('public')->assertExists(self::DIPAKAI);
    }

    /**
     * Staf dapat menyisipkan gambar lalu menyusun tulisannya berjam-jam
     * sebelum menekan Simpan. Selama itu berkasnya sudah ada di disk
     * tetapi belum dirujuk baris mana pun — dan belum boleh disentuh.
     */
    #[Test]
    public function berkas_yang_baru_diunggah_tidak_dihapus(): void
    {
        Storage::fake('public');
        $this->berkas(self::YATIM, umurJam: 1);

        $this->artisan('editor:purge-images')
            ->expectsOutputToContain('1 berkas dilewati')
            ->assertSuccessful();

        Storage::disk('public')->assertExists(self::YATIM);
    }

    #[Test]
    public function jeda_dapat_diperpendek(): void
    {
        Storage::fake('public');
        $this->berkas(self::YATIM, umurJam: 1);

        $this->artisan('editor:purge-images', ['--grace' => 0])->assertSuccessful();

        Storage::disk('public')->assertMissing(self::YATIM);
    }

    #[Test]
    public function mode_uji_tidak_menghapus_apa_pun(): void
    {
        Storage::fake('public');
        $this->berkas(self::YATIM);

        $this->artisan('editor:purge-images', ['--dry-run' => true])
            ->expectsOutputToContain('AKAN dihapus')
            ->assertSuccessful();

        Storage::disk('public')->assertExists(self::YATIM);
    }

    #[Test]
    public function direktori_yang_belum_ada_tidak_menggagalkan_perintah(): void
    {
        Storage::fake('public');

        $this->artisan('editor:purge-images')
            ->expectsOutputToContain('Belum ada direktori unggahan editor.')
            ->assertSuccessful();
    }

    /**
     * Tripwire untuk daftar kolom di dalam perintahnya.
     *
     * Kolom baru yang memakai <RichTextField> di antarmuka tetapi lupa
     * didaftarkan membuat perintah ini menganggap gambar di dalamnya
     * tidak terpakai, lalu menghapusnya. Kerusakannya baru terlihat
     * berhari-hari kemudian, di halaman publik, tanpa jejak sebabnya.
     *
     * Karena itu yang dihitung adalah jumlah editor di sisi klien, bukan
     * sesuatu di sisi PHP: di sanalah kolom baru ditambahkan.
     */
    #[Test]
    public function setiap_editor_kaya_punya_kolom_terdaftar(): void
    {
        $editors = 0;

        $berkas = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(resource_path('js'), RecursiveDirectoryIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($berkas as $file) {
            if ($file->getExtension() !== 'tsx' || $file->getFilename() === 'rich-text-field.tsx') {
                continue;
            }

            $editors += substr_count((string) file_get_contents($file->getPathname()), '<RichTextField');
        }

        $reflection = new ReflectionClass(PurgeOrphanedEditorImages::class);
        $terdaftar = $reflection->getConstant('HTML_COLUMNS');

        $this->assertSame(
            $editors,
            count((array) $terdaftar),
            'Jumlah <RichTextField> di resources/js tidak sama dengan jumlah kolom '
            .'di PurgeOrphanedEditorImages::HTML_COLUMNS. Daftarkan kolom barunya, '
            .'atau perintah pembersih akan menghapus gambarnya sebagai yatim.',
        );
    }

    /**
     * Berkas di luar direktori editor bukan urusan perintah ini: sampul
     * artikel, logo mitra, dan foto peserta punya daur hidupnya sendiri
     * yang terikat pada barisnya masing-masing.
     */
    #[Test]
    public function berkas_di_luar_direktori_editor_tidak_disentuh(): void
    {
        Storage::fake('public');
        $this->berkas('artikel/sampul.jpg');
        $this->berkas(self::YATIM);

        $this->artisan('editor:purge-images')->assertSuccessful();

        Storage::disk('public')->assertExists('artikel/sampul.jpg');
        Storage::disk('public')->assertMissing(self::YATIM);
    }
}
