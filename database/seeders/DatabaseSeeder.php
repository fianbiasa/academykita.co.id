<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Database\Seeders;

use App\Modules\Catalog\Database\Seeders\TrainingCatalogSeeder;
use App\Modules\Content\Database\Seeders\FaqSeeder;
use App\Modules\Content\Database\Seeders\HalamanHukumSeeder;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Database\Seeders\KitaPersonnelSeeder;
use Illuminate\Database\Seeder;

/**
 * Orkestrator. Isi sebenarnya berada di seeder masing-masing modul.
 *
 * Urutannya mengikuti arah ketergantungan: pengaturan dan katalog lebih
 * dulu, baru akun pengguna.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /*
         * Aman dijalankan di produksi, dan karena itu dijalankan setiap
         * deploy. Keempatnya tidak pernah menimpa nilai yang sudah ada,
         * sehingga menjalankannya ulang tidak mengembalikan suntingan
         * KITA ke naskah bawaan.
         *
         * HalamanHukumSeeder dan FaqSeeder didaftarkan di sini karena
         * sebelumnya hanya ada sebagai berkas: isinya ikut terdeploy
         * tetapi tidak pernah berjalan, dan halaman hukum maupun FAQ
         * tetap kosong di produksi berbulan-bulan tanpa ada yang
         * menyadarinya sampai pengunjung menemukan tautan yang 404.
         */
        $this->call([
            SettingSeeder::class,
            TrainingCatalogSeeder::class,
            HalamanHukumSeeder::class,
            FaqSeeder::class,
        ]);

        if (app()->isProduction()) {
            return;
        }

        /*
         * Keduanya hanya untuk lingkungan pengembangan.
         *
         * KitaPersonnelSeeder membuat tujuh akun berkata sandi seragam dan
         * menolak berjalan di produksi. Penolakannya berupa pengecualian,
         * sehingga memanggilnya tanpa syarat di sini membuat `db:seed`
         * gagal di tengah jalan — setelah pengaturan tersimpan, sebelum
         * perintahnya selesai. Akun pengelola pertama di produksi dibuat
         * lewat tinker atau panel admin.
         */
        $this->call([
            KitaPersonnelSeeder::class,
            DemoContentSeeder::class,
        ]);
    }
}
