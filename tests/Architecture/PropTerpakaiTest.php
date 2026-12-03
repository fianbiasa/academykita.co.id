<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Data yang dikirim controller harus benar-benar digambar halamannya.
 *
 * Kegagalannya diam, sama seperti kunci terjemahan yang hilang: tidak
 * ada galat, tidak ada baris log, dan tes feature pun lolos karena
 * propnya memang ada di muatan Inertia. Yang keliru hanyalah bahwa
 * tidak satu pun komponen membacanya.
 *
 * Itulah yang terjadi pada foto pengajar. `avatarPath` dikirim
 * MentorController sejak halaman itu dibuat, tetapi kedua komponennya
 * tidak punya satu pun <img>. Owner mengunggah foto, halaman
 * pengaturan berkata berhasil, berkasnya benar tersimpan dan dapat
 * dibuka langsung lewat alamatnya — dan halaman publiknya tetap
 * kosong.
 *
 * Daftar di bawah sengaja pendek dan ditulis tangan. Memeriksa SELURUH
 * prop akan menghasilkan puluhan pengecualian yang lebih sulit dirawat
 * daripada masalahnya; yang dijaga di sini hanyalah yang pernah
 * benar-benar meleset.
 */
class PropTerpakaiTest extends TestCase
{
    /**
     * Berkas antarmuka => prop yang wajib dirujuk di dalamnya.
     *
     * @var array<string, list<string>>
     */
    private const WAJIB_DIRUJUK = [
        'resources/js/pages/public/mentors/index.tsx' => ['avatarPath'],
        'resources/js/pages/public/mentors/show.tsx' => ['avatarPath'],
        'resources/js/pages/admin/mentors/index.tsx' => ['avatarPath'],
        'resources/js/pages/admin/mentors/form.tsx' => ['avatarPath'],
        'resources/js/pages/public/gallery/index.tsx' => ['coverPath'],
        'resources/js/pages/public/gallery/show.tsx' => ['path'],
        'resources/js/pages/admin/gallery/index.tsx' => ['coverPath'],
        'resources/js/pages/admin/gallery/photos.tsx' => ['path'],
        /*
         * `icon` bidang pelatihan pernah dikirim HomeController tetapi
         * tidak pernah dibaca: beranda memilih ikonnya dari tabel slug
         * yang ditulis keras, sehingga nama ikon yang diketik staf di
         * halaman admin tidak berpengaruh sama sekali — tanpa galat,
         * tanpa penjelasan. Dilaporkan 3 Desember 2026.
         */
        'resources/js/pages/public/home.tsx' => ['icon'],
        'resources/js/pages/admin/fields/index.tsx' => ['icon'],

        /*
         * Hak membatalkan dikirim server, bukan disimpulkan ulang di
         * peramban. Syarat yang ditulis dua kali sempat berbeda arah —
         * tombolnya muncul saat pelatihan berjalan dan hilang saat
         * belum mulai — jadi penggunaannya dijaga di sini.
         */
        'resources/js/pages/participant/enrollments/show.tsx' => ['canCancel', 'cancelNeedsStaff'],

        /*
         * Susunan bertingkat seluruhnya bersandar pada dua prop ini.
         * `parentId` yang tidak dibaca membuat layarnya menggambar
         * daftar rata — tautan yang sudah dikelompokkan staf berjajar
         * seolah pengelompokannya tidak tersimpan, padahal situs
         * publiknya menampilkannya sebagai submenu. Dan
         * `supportsNesting` yang tidak dibaca menawarkan submenu di
         * kaki halaman, tempat validasi server selalu menolaknya.
         */
        'resources/js/pages/admin/menu/index.tsx' => ['parentId', 'supportsNesting'],
    ];

    #[Test]
    public function prop_yang_dikirim_controller_benar_benar_digambar(): void
    {
        $terlewat = [];

        foreach (self::WAJIB_DIRUJUK as $berkas => $props) {
            $jalur = base_path($berkas);

            if (! is_file($jalur)) {
                $terlewat[] = "{$berkas} — berkasnya tidak ada";

                continue;
            }

            $isi = (string) file_get_contents($jalur);

            foreach ($props as $prop) {
                if (! str_contains($isi, $prop)) {
                    $terlewat[] = "{$berkas} — tidak merujuk `{$prop}`";
                }
            }
        }

        $this->assertSame(
            [],
            $terlewat,
            "Halaman berikut menerima data yang tidak pernah digambarnya.\n"
            ."Tidak ada galat yang muncul; yang terjadi hanyalah halaman kosong.\n"
            .implode("\n", $terlewat),
        );
    }
}
