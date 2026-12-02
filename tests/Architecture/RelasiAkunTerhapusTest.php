<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use SplFileInfo;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Relasi ke akun harus tetap menemukan akun yang sudah dihapus.
 *
 * User memakai SoftDeletes, dan penghapusannya memang dibuat lunak agar
 * pendaftaran, presensi, pembayaran, dan sertifikat yang menunjuk akun
 * itu tidak ikut hilang. Tetapi Eloquent menerapkan global scope
 * SoftDeletes pada relasi juga: tanpa `withTrashed()`, `$e->participant`
 * mengembalikan null, dan baris berikutnya yang membaca `->name`
 * melempar galat 500.
 *
 * Itu benar-benar terjadi di produksi pada 2 Desember 2026. Owner
 * menghapus beberapa akun lewat Manajemen Akun, lalu halaman Pendaftaran
 * mati seluruhnya — bukan satu baris yang kosong, melainkan seluruh
 * daftarnya tidak dapat dibuka.
 *
 * Tes ini membaca berkas model, bukan menjalankan kueri, supaya relasi
 * BARU yang ditambahkan belakangan ikut terjaring tanpa seorang pun
 * perlu mengingat aturan ini.
 */
class RelasiAkunTerhapusTest extends TestCase
{
    /**
     * Relasi yang SENGAJA tidak memuat akun terhapus.
     *
     * Pengajar sebuah batch adalah daftar siapa yang mengampu sekarang,
     * bukan catatan sejarah. Pengajar yang akunnya dihapus memang harus
     * lenyap dari situ — termasuk dari halaman publiknya.
     *
     * @var list<string>
     */
    private const DIKECUALIKAN = [
        'belongsToMany(User::class',
    ];

    #[Test]
    public function setiap_relasi_belongs_to_akun_memuat_yang_terhapus(): void
    {
        $pelanggaran = [];

        foreach ($this->berkasModel() as $berkas) {
            $isi = (string) file_get_contents($berkas->getPathname());

            foreach (explode("\n", $isi) as $nomor => $baris) {
                if (! str_contains($baris, 'belongsTo(User::class')) {
                    continue;
                }

                if (str_contains($baris, '->withTrashed()')) {
                    continue;
                }

                $pelanggaran[] = sprintf(
                    '%s:%d — relasi ke User tanpa withTrashed(); akun yang dihapus '
                    .'membuat relasi ini null dan halamannya galat 500.',
                    $this->relatif($berkas),
                    $nomor + 1,
                );
            }
        }

        $this->assertSame([], $pelanggaran, implode("\n", $pelanggaran));
    }

    /**
     * Pengecualiannya didokumentasikan, bukan sekadar tidak terjaring.
     *
     * Tes di atas hanya memeriksa belongsTo. Bila suatu saat ada yang
     * menambahkan `withTrashed()` pada daftar pengajar batch, tes ini
     * yang mengingatkan bahwa itu keputusan berbeda — bukan kelalaian
     * yang sedang diperbaiki.
     */
    #[Test]
    public function daftar_pengajar_batch_sengaja_tidak_memuat_akun_terhapus(): void
    {
        $isi = (string) file_get_contents(
            base_path('app/Modules/Scheduling/Models/Batch.php'),
        );

        foreach (explode("\n", $isi) as $baris) {
            if (! str_contains($baris, self::DIKECUALIKAN[0])) {
                continue;
            }

            $this->assertStringNotContainsString(
                '->withTrashed()',
                $baris,
                'Pengajar yang akunnya dihapus tidak boleh tetap tampil mengampu batch.',
            );

            return;
        }

        $this->fail('Relasi pengajar batch tidak ditemukan — tes ini perlu diperbarui.');
    }

    /**
     * @return iterable<SplFileInfo>
     */
    private function berkasModel(): iterable
    {
        return Finder::create()
            ->files()
            ->in(base_path('app'))
            ->name('*.php')
            ->path('Models');
    }

    private function relatif(SplFileInfo $berkas): string
    {
        return str_replace(base_path().'/', '', $berkas->getPathname());
    }
}
