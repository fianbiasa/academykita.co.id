<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature\Admin;

use App\Modules\Certification\Services\CertificatePdfRenderer;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Mengunggah stempel dan tanda tangan sertifikat.
 *
 * Menggantikan penyalinan lewat SSH, yang punya tiga jebakan tanpa
 * gejala: nama berkas harus diganti, kepemilikan menjadi root, dan
 * foldernya harus dibuat lebih dulu. Bila satu meleset, sertifikat tetap
 * terbit — hanya tanpa tanda tangan.
 */
class KopSertifikatTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> */
    private array $simpanan = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->amankanBerkasNyata();
        $this->bersihkan();
    }

    protected function tearDown(): void
    {
        $this->bersihkan();
        $this->kembalikanBerkasNyata();

        parent::tearDown();
    }

    /**
     * Folder ini NYATA, bukan tiruan: berkasnya dibaca dompdf lewat
     * jalur berkas, sehingga Storage::fake tidak dapat dipakai.
     *
     * Artinya tes ini menulis dan menghapus di tempat yang sama dengan
     * stempel serta tanda tangan sungguhan. Isinya disimpan dulu dan
     * dikembalikan setelah selesai — tanpa itu, menjalankan tes di mesin
     * yang sudah memasang tanda tangannya akan menghapusnya, dan
     * sertifikat berikutnya tercetak polos tanpa ada yang tahu sebabnya.
     */
    private function amankanBerkasNyata(): void
    {
        foreach ($this->berkasDiFolder() as $berkas) {
            $this->simpanan[$berkas] = (string) file_get_contents($berkas);
        }
    }

    private function kembalikanBerkasNyata(): void
    {
        foreach ($this->simpanan as $berkas => $isi) {
            file_put_contents($berkas, $isi);
        }

        $this->simpanan = [];
    }

    /**
     * @return list<string>
     */
    private function berkasDiFolder(): array
    {
        $folder = dirname(CertificatePdfRenderer::jalurKop('x'));

        if (! is_dir($folder)) {
            return [];
        }

        return array_values(array_filter(
            (array) glob($folder.'/*'),
            fn (mixed $berkas): bool => is_string($berkas) && is_file($berkas),
        ));
    }

    /**
     * Membersihkan SELURUH isi foldernya, bukan hanya dua nama yang
     * diharapkan.
     *
     * Folder ini nyata, bukan tiruan — berkasnya dibaca dompdf lewat
     * jalur berkas, sehingga Storage::fake tidak dapat dipakai. Tes yang
     * hanya menghapus nama yang diharapkannya akan meninggalkan sampah
     * ketika yang tersimpan justru nama lain, dan sampah itu membuat tes
     * BERIKUTNYA gagal — di tempat yang tidak ada hubungannya.
     */
    private function bersihkan(): void
    {
        foreach ($this->berkasDiFolder() as $berkas) {
            unlink($berkas);
        }
    }

    private function png(string $nama = 'ttd.png'): UploadedFile
    {
        return UploadedFile::fake()->image($nama, 400, 200);
    }

    #[Test]
    public function pemilik_dapat_mengunggah_tanda_tangan(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.kop.store'), [
                'jenis' => 'tanda_tangan',
                'berkas' => $this->png(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertFileExists(
            CertificatePdfRenderer::jalurKop(CertificatePdfRenderer::BERKAS_TANDA_TANGAN),
        );
    }

    /**
     * Nama berkasnya ditentukan aplikasi, bukan diambil dari unggahan.
     * Inilah jebakan pertama penyalinan manual yang hilang di sini.
     */
    #[Test]
    public function nama_berkas_unggahan_tidak_menentukan_nama_simpanannya(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.kop.store'), [
                'jenis' => 'stempel',
                'berkas' => $this->png('nama-sembarang.png'),
            ]);

        $this->assertFileExists(
            CertificatePdfRenderer::jalurKop(CertificatePdfRenderer::BERKAS_STEMPEL),
        );
        $this->assertFileDoesNotExist(
            CertificatePdfRenderer::jalurKop('nama-sembarang.png'),
        );
    }

    /**
     * Pagar yang sebenarnya.
     *
     * Jenis yang datang dari permintaan dipakai memilih nama berkas.
     * Tanpa daftar tertutup, nilai karangan menjadi jalan menuju
     * penulisan berkas sembarang di luar folder yang dimaksud.
     */
    #[Test]
    public function jenis_berkas_di_luar_daftar_ditolak(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.kop.store'), [
                'jenis' => '../../../.env',
                'berkas' => $this->png(),
            ])
            ->assertSessionHasErrors('jenis');
    }

    /**
     * Stempel dan tanda tangan dibubuhkan menumpuk di atas garis nama.
     * JPEG tidak mengenal transparansi: yang tercetak kotak putih yang
     * menutupi apa pun di bawahnya.
     */
    #[Test]
    public function berkas_selain_png_ditolak(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.kop.store'), [
                'jenis' => 'tanda_tangan',
                'berkas' => UploadedFile::fake()->image('ttd.jpg'),
            ])
            ->assertSessionHasErrors('berkas');
    }

    #[Test]
    public function berkas_dapat_dihapus_kembali(): void
    {
        $pemilik = User::factory()->owner()->create();

        $this->actingAs($pemilik)->post(route('admin.kop.store'), [
            'jenis' => 'stempel',
            'berkas' => $this->png(),
        ]);

        $this->actingAs($pemilik)
            ->post(route('admin.kop.destroy'), ['jenis' => 'stempel'])
            ->assertSessionHasNoErrors();

        $this->assertFileDoesNotExist(
            CertificatePdfRenderer::jalurKop(CertificatePdfRenderer::BERKAS_STEMPEL),
        );
    }

    /**
     * Tanda tangan direktur bukan urusan staf.
     */
    #[Test]
    public function staf_tidak_dapat_mengunggah(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->post(route('admin.kop.store'), [
                'jenis' => 'tanda_tangan',
                'berkas' => $this->png(),
            ])
            ->assertForbidden();
    }

    #[Test]
    public function halaman_pengaturan_menunjukkan_keadaan_berkasnya(): void
    {
        $pemilik = User::factory()->owner()->create();

        $this->actingAs($pemilik)
            ->get(route('admin.settings.index'))
            ->assertInertia(fn ($page) => $page
                ->where('kop.tanda_tangan', false)
                ->etc());

        $this->actingAs($pemilik)->post(route('admin.kop.store'), [
            'jenis' => 'tanda_tangan',
            'berkas' => $this->png(),
        ]);

        $this->actingAs($pemilik)
            ->get(route('admin.settings.index'))
            ->assertInertia(fn ($page) => $page
                ->where('kop.tanda_tangan', true)
                ->etc());
    }
}
