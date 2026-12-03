<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Database\Seeders;

use App\Modules\Content\Database\Seeders\FaqSeeder;
use App\Modules\Content\Database\Seeders\HalamanHukumSeeder;
use App\Modules\Content\Database\Seeders\MenuBawaanSeeder;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use Illuminate\Database\Seeder;

/**
 * Isi bawaan yang aman ditanam ulang pada SETIAP deploy.
 *
 * Inilah satu-satunya daftar yang boleh dipanggil deploy.sh. Ketiganya
 * sudah diperiksa satu per satu: tidak satu pun menimpa nilai yang sudah
 * ada di basis data.
 *
 * - SettingSeeder mengisi kunci pengaturan yang belum ada dan hanya
 *   menyegarkan label serta tipenya, yang milik kode.
 * - HalamanHukumSeeder melewati halaman yang slug-nya sudah ada.
 * - FaqSeeder melewati pertanyaan yang teksnya sudah ada.
 * - MenuBawaanSeeder melewati tautan menu yang sudah ada, sehingga
 *   susunan yang diatur staf tidak pernah kembali ke bawaan.
 *
 * TrainingCatalogSeeder SENGAJA TIDAK ADA DI SINI. Ia memakai
 * updateOrCreate dan dengan itu menimpa nama, slug, lembaga sertifikasi,
 * metode pelaksanaan, masa berlaku sertifikat, tanda unggulan, urutan,
 * dan status terbit setiap skema — seluruhnya kolom yang diubah Owner
 * lewat halaman admin.
 *
 * Hal itu benar-benar terjadi pada 2 Desember 2026: deploy memanggil
 * `db:seed` tanpa kelas, seluruh 17 skema tertimpa pukul 14:01:47, dan
 * penyuntingan terakhir di halaman admin tercatat 46 menit sebelumnya.
 * Tidak ada galat, tidak ada jejak audit untuk skema, dan tidak ada
 * cadangan untuk membandingkan — tidak akan pernah bisa dipastikan apa
 * yang hilang. Karena itu daftar ini eksplisit, bukan "semua seeder".
 *
 * Menambahkan seeder ke sini berarti menyatakan ia tidak pernah menimpa.
 * IsiBawaanDeployTest membuktikan pernyataan itu, bukan mempercayainya.
 */
class IsiBawaanSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            HalamanHukumSeeder::class,
            FaqSeeder::class,
            MenuBawaanSeeder::class,
        ]);
    }
}
