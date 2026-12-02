<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Database\Seeders;

use App\Modules\Catalog\Database\Seeders\TrainingCatalogSeeder;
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
         * IsiBawaanSeeder memuat yang aman ditanam ulang kapan pun;
         * itulah yang dipanggil deploy.sh.
         *
         * TrainingCatalogSeeder dipanggil di sini SAJA, tidak di
         * IsiBawaanSeeder. Ia memakai updateOrCreate dan menimpa kolom
         * yang diubah Owner lewat halaman admin — wajar saat memasang
         * aplikasi baru, merusak bila diulang di produksi yang sudah
         * berjalan.
         */
        $this->call([
            IsiBawaanSeeder::class,
            TrainingCatalogSeeder::class,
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
