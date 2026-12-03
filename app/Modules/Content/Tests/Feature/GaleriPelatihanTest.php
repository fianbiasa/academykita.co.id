<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Tests\Feature;

use App\Modules\Content\Models\GalleryAlbum;
use App\Modules\Content\Models\GalleryPhoto;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Galeri pelatihan: album dokumentasi dan fotonya.
 *
 * Yang dijaga paling ketat ada dua. Pertama, album yang belum siap —
 * draf, atau terbit tetapi belum berfoto — tidak pernah sampai ke
 * pengunjung, baik lewat daftar maupun lewat alamat yang ditebak.
 * Kedua, berkas foto benar-benar terhapus dari disk ketika albumnya
 * dibuang; kunci asingnya hanya membereskan barisnya.
 */
class GaleriPelatihanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        Storage::fake('public');
    }

    private function albumBerfoto(int $jumlahFoto = 2, array $atribut = []): GalleryAlbum
    {
        $album = GalleryAlbum::factory()->create($atribut);

        GalleryPhoto::factory()->count($jumlahFoto)->create([
            'gallery_album_id' => $album->id,
        ]);

        return $album->refresh();
    }

    #[Test]
    public function galeri_menampilkan_album_terbit_yang_berfoto(): void
    {
        $this->albumBerfoto(atribut: ['title' => 'Pelatihan Ahli K3 Umum']);

        $this->get('/galeri')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/gallery/index')
                ->has('albums', 1)
                ->where('albums.0.title', 'Pelatihan Ahli K3 Umum')
                ->where('albums.0.photosCount', 2));
    }

    #[Test]
    public function album_draf_tidak_tampil_dan_alamatnya_menjawab_404(): void
    {
        $album = $this->albumBerfoto(atribut: ['is_published' => false]);

        $this->get('/galeri')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('albums', 0));

        $this->get("/galeri/{$album->slug}")->assertNotFound();
    }

    #[Test]
    public function album_terbit_tanpa_foto_tidak_tampil_dan_alamatnya_menjawab_404(): void
    {
        /*
         * Album kosong adalah kerangka yang baru dibuat staf. Terbit
         * tanpa isi, ia hanya menghasilkan kartu kosong yang membawa
         * pengunjung ke halaman kosong pula.
         */
        $album = GalleryAlbum::factory()->create(['is_published' => true]);

        $this->get('/galeri')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('albums', 0));

        $this->get("/galeri/{$album->slug}")->assertNotFound();
    }

    #[Test]
    public function alamat_galeri_tidak_tertelan_route_halaman_statis(): void
    {
        /*
         * Modul Content mendaftarkan catch-all `{page}` yang menangkap
         * satu segmen apa pun. Bila urutan pendaftarannya terbalik,
         * `/galeri` berhenti di PageController dan menjawab 404 sebagai
         * halaman statis yang tidak ada.
         */
        $this->get('/galeri')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('public/gallery/index'));
    }

    #[Test]
    public function halaman_album_menampilkan_fotonya_menurut_urutan(): void
    {
        $album = GalleryAlbum::factory()->create(['title' => 'Pelatihan Rigger']);

        GalleryPhoto::factory()->create([
            'gallery_album_id' => $album->id,
            'caption' => 'Foto kedua',
            'sort_order' => 2,
        ]);
        GalleryPhoto::factory()->create([
            'gallery_album_id' => $album->id,
            'caption' => 'Foto pertama',
            'sort_order' => 1,
        ]);

        $this->get("/galeri/{$album->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/gallery/show')
                ->where('album.title', 'Pelatihan Rigger')
                ->has('photos', 2)
                ->where('photos.0.caption', 'Foto pertama')
                ->where('photos.1.caption', 'Foto kedua'));
    }

    #[Test]
    public function sampul_album_adalah_foto_pertamanya_menurut_urutan(): void
    {
        $album = GalleryAlbum::factory()->create();

        GalleryPhoto::factory()->create([
            'gallery_album_id' => $album->id,
            'path' => 'galeri/belakang.jpg',
            'sort_order' => 5,
        ]);
        GalleryPhoto::factory()->create([
            'gallery_album_id' => $album->id,
            'path' => 'galeri/depan.jpg',
            'sort_order' => 1,
        ]);

        $this->get('/galeri')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('albums.0.coverPath', 'galeri/depan.jpg'));
    }

    #[Test]
    public function peserta_tidak_dapat_membuka_galeri_admin(): void
    {
        $this->actingAs(User::factory()->participant()->create())
            ->get('/admin/galeri')
            ->assertForbidden();
    }

    #[Test]
    public function layar_album_admin_merender_komponennya(): void
    {
        $album = $this->albumBerfoto(2, ['title' => 'Pelatihan Hiperkes']);

        $this->actingAs(User::factory()->staff()->create())
            ->get('/admin/galeri')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/gallery/index')
                ->has('albums', 1)
                ->where('albums.0.title', 'Pelatihan Hiperkes')
                ->where('albums.0.photosCount', 2)
                ->where('albums.0.coverPath', $album->photos->first()->path));
    }

    #[Test]
    public function layar_foto_admin_merender_komponennya(): void
    {
        $album = $this->albumBerfoto(3);

        $this->actingAs(User::factory()->staff()->create())
            ->get("/admin/galeri/{$album->id}/foto")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/gallery/photos')
                ->where('album.id', $album->id)
                ->has('photos', 3));
    }

    #[Test]
    public function staf_membuat_album_dan_slugnya_dibuatkan_dari_judul(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/galeri', [
                'title' => 'Pelatihan Petugas P3K',
                'is_published' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('gallery_albums', [
            'title' => 'Pelatihan Petugas P3K',
            'slug' => 'pelatihan-petugas-p3k',
        ]);
    }

    #[Test]
    public function judul_album_yang_sama_tidak_menghasilkan_slug_kembar(): void
    {
        $staf = User::factory()->staff()->create();

        $this->actingAs($staf)
            ->post('/admin/galeri', ['title' => 'Pelatihan Scaffolding'])
            ->assertRedirect();

        $this->actingAs($staf)
            ->post('/admin/galeri', ['title' => 'Pelatihan Scaffolding'])
            ->assertRedirect();

        $this->assertDatabaseHas('gallery_albums', ['slug' => 'pelatihan-scaffolding']);
        $this->assertDatabaseHas('gallery_albums', ['slug' => 'pelatihan-scaffolding-2']);
    }

    #[Test]
    public function judul_album_wajib_diisi(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post('/admin/galeri', ['title' => ''])
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('gallery_albums', 0);
    }

    #[Test]
    public function staf_mengunggah_beberapa_foto_sekaligus(): void
    {
        $album = GalleryAlbum::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/galeri/{$album->id}/foto", [
                'photos' => [
                    UploadedFile::fake()->image('satu.jpg'),
                    UploadedFile::fake()->image('dua.jpg'),
                    UploadedFile::fake()->image('tiga.jpg'),
                ],
            ])
            ->assertRedirect();

        $this->assertSame(3, $album->photos()->count());

        foreach ($album->photos as $foto) {
            Storage::disk('public')->assertExists($foto->path);
        }
    }

    #[Test]
    public function urutan_foto_baru_melanjutkan_urutan_terbesar(): void
    {
        /*
         * Dihitung dari urutan terbesar, bukan dari jumlah foto. Setelah
         * foto di tengah album dihapus, jumlahnya mengecil sementara
         * urutan yang terpakai tidak — menghitung dari jumlah akan
         * menabrakkan foto baru ke urutan yang sudah dipakai.
         */
        $album = GalleryAlbum::factory()->create();

        GalleryPhoto::factory()->create(['gallery_album_id' => $album->id, 'sort_order' => 1]);
        $tengah = GalleryPhoto::factory()->create(['gallery_album_id' => $album->id, 'sort_order' => 2]);
        GalleryPhoto::factory()->create(['gallery_album_id' => $album->id, 'sort_order' => 3]);
        $tengah->delete();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/galeri/{$album->id}/foto", [
                'photos' => [UploadedFile::fake()->image('baru.jpg')],
            ])
            ->assertRedirect();

        $this->assertSame(4, (int) $album->photos()->max('sort_order'));
    }

    #[Test]
    public function berkas_yang_bukan_gambar_ditolak(): void
    {
        $album = GalleryAlbum::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/galeri/{$album->id}/foto", [
                'photos' => [UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')],
            ])
            ->assertSessionHasErrors('photos.0');

        $this->assertSame(0, $album->photos()->count());
    }

    #[Test]
    public function entri_foto_yang_kosong_ditolak_alih_alih_meledak(): void
    {
        /*
         * Entri kosong muncul ketika sebuah berkas gagal terkirim utuh.
         * Ia harus berhenti di validasi dan muncul sebagai pesan di
         * bawah kolomnya; kalau lolos, ia baru meledak di dalam
         * perulangan penyimpanan sebagai 500 yang tidak menyebut berkas
         * mana pun.
         */
        $album = GalleryAlbum::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/galeri/{$album->id}/foto", [
                'photos' => [UploadedFile::fake()->image('ada.jpg'), null],
            ])
            ->assertSessionHasErrors('photos.1');

        $this->assertSame(0, $album->photos()->count());
    }

    #[Test]
    public function kiriman_melebihi_batas_sekali_unggah_ditolak_seluruhnya(): void
    {
        /*
         * Peramban sudah menahan kiriman sebesar ini, tetapi penahannya
         * ada di sisi yang dapat dilewati. Aturan di server yang
         * menentukan, dan penolakannya harus utuh: menyimpan sebagian
         * lalu menolak sisanya meninggalkan album setengah terisi tanpa
         * ada yang tahu mana yang tertinggal.
         */
        $album = GalleryAlbum::factory()->create();

        $terlaluBanyak = array_map(
            fn (int $urutan): UploadedFile => UploadedFile::fake()->image("foto-{$urutan}.jpg"),
            range(1, $this->batasSekaliUnggah() + 1),
        );

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/galeri/{$album->id}/foto", ['photos' => $terlaluBanyak])
            ->assertSessionHasErrors('photos');

        $this->assertSame(0, $album->photos()->count());
    }

    #[Test]
    public function layar_foto_membawa_batas_unggahan_yang_benar_benar_berlaku(): void
    {
        /*
         * Angka yang dipajang layar harus angka yang benar-benar
         * ditegakkan PHP, bukan angka yang diinginkan aplikasi. Bila
         * pool diatur lebih ketat daripada aplikasi, janji kepada staf
         * harus ikut mengecil — kalau tidak, berkas kelebihannya dibuang
         * tanpa satu pun pesan.
         */
        $album = GalleryAlbum::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->get("/admin/galeri/{$album->id}/foto")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('maxPerUpload', $this->batasSekaliUnggah())
                ->where('maxPhotoMb', 5)
                ->where('maxTotalBytes', fn (int $byte): bool => $byte > 0)
                ->etc());
    }

    #[Test]
    public function foto_yang_diunggah_ditulis_ulang_sebagai_webp(): void
    {
        /*
         * Berkas dari kamera panitia kerap 4–5 MB untuk satu foto. Disimpan
         * apa adanya, ia dikirim utuh ke setiap pengunjung halaman galeri.
         * Penulisan ulang ini sekaligus membuang metadata EXIF — termasuk
         * koordinat GPS yang disematkan ponsel.
         */
        $album = GalleryAlbum::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/galeri/{$album->id}/foto", [
                'photos' => [UploadedFile::fake()->image('dari-kamera.jpg', 2400, 1600)],
            ])
            ->assertRedirect();

        $foto = $album->photos()->sole();

        $this->assertStringEndsWith('.webp', $foto->path);
        Storage::disk('public')->assertExists($foto->path);
    }

    #[Test]
    public function foto_yang_lebih_lebar_dari_batas_dikecilkan(): void
    {
        $album = GalleryAlbum::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/galeri/{$album->id}/foto", [
                'photos' => [UploadedFile::fake()->image('besar.jpg', 3200, 2400)],
            ])
            ->assertRedirect();

        [$lebar, $tinggi] = $this->ukuranTersimpan($album->photos()->sole()->path);

        $this->assertSame(1600, $lebar);
        $this->assertSame(1200, $tinggi, 'Rasio aslinya harus terjaga, bukan dipaksa ke kotak.');
    }

    #[Test]
    public function foto_yang_sudah_lebih_sempit_tidak_diperbesar(): void
    {
        /*
         * Memperbesar tidak menambah satu pun detail; ia hanya
         * mengaburkannya sambil menggandakan berat berkasnya.
         */
        $album = GalleryAlbum::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/galeri/{$album->id}/foto", [
                'photos' => [UploadedFile::fake()->image('kecil.jpg', 800, 600)],
            ])
            ->assertRedirect();

        $this->assertSame([800, 600], $this->ukuranTersimpan($album->photos()->sole()->path));
    }

    /**
     * Lebar dan tinggi berkas yang benar-benar mendarat di disk.
     *
     * @return array{int, int}
     */
    private function ukuranTersimpan(string $path): array
    {
        $ukuran = getimagesize(Storage::disk('public')->path($path));

        $this->assertNotFalse($ukuran, "Berkas {$path} tidak terbaca sebagai gambar.");

        return [$ukuran[0], $ukuran[1]];
    }

    /**
     * Batas jumlah yang sebenarnya berlaku: yang terkecil antara angka
     * aplikasi dan `max_file_uploads` milik PHP yang menjalankan tes.
     */
    private function batasSekaliUnggah(): int
    {
        $batasPhp = (int) ini_get('max_file_uploads');

        return $batasPhp > 0 ? min(20, $batasPhp) : 20;
    }

    #[Test]
    public function foto_milik_album_lain_tidak_dapat_dihapus_lewat_alamat_album_ini(): void
    {
        $album = GalleryAlbum::factory()->create();
        $albumLain = $this->albumBerfoto(1);
        $fotoAlbumLain = $albumLain->photos->first();

        $this->actingAs(User::factory()->staff()->create())
            ->delete("/admin/galeri/{$album->id}/foto/{$fotoAlbumLain->id}")
            ->assertNotFound();

        $this->assertModelExists($fotoAlbumLain);
    }

    #[Test]
    public function menghapus_foto_ikut_menghapus_berkasnya(): void
    {
        $album = GalleryAlbum::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/galeri/{$album->id}/foto", [
                'photos' => [UploadedFile::fake()->image('satu.jpg')],
            ]);

        $foto = $album->photos()->firstOrFail();
        Storage::disk('public')->assertExists($foto->path);

        $this->actingAs(User::factory()->staff()->create())
            ->delete("/admin/galeri/{$album->id}/foto/{$foto->id}")
            ->assertRedirect();

        Storage::disk('public')->assertMissing($foto->path);
        $this->assertDatabaseCount('gallery_photos', 0);
    }

    #[Test]
    public function menghapus_album_ikut_menghapus_berkas_seluruh_fotonya(): void
    {
        /*
         * Kunci asingnya cascade, tetapi yang ikut terhapus hanyalah
         * barisnya. Tanpa pembersihan eksplisit, berkasnya tinggal di
         * disk tanpa satu pun baris yang menunjuknya.
         */
        $album = GalleryAlbum::factory()->create();

        $this->actingAs(User::factory()->staff()->create())
            ->post("/admin/galeri/{$album->id}/foto", [
                'photos' => [
                    UploadedFile::fake()->image('satu.jpg'),
                    UploadedFile::fake()->image('dua.jpg'),
                ],
            ]);

        $jalur = $album->photos()->pluck('path')->all();

        $this->actingAs(User::factory()->staff()->create())
            ->delete("/admin/galeri/{$album->id}")
            ->assertRedirect();

        foreach ($jalur as $satu) {
            Storage::disk('public')->assertMissing($satu);
        }

        $this->assertDatabaseCount('gallery_albums', 0);
        $this->assertDatabaseCount('gallery_photos', 0);
    }

    #[Test]
    public function album_terbit_masuk_sitemap_dan_album_draf_tidak(): void
    {
        $tayang = $this->albumBerfoto();
        $draf = $this->albumBerfoto(atribut: ['is_published' => false]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee("/galeri/{$tayang->slug}")
            ->assertDontSee("/galeri/{$draf->slug}");
    }
}
