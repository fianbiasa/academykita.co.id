<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Database\Seeders;

use App\Modules\Content\Enums\MenuLocation;
use App\Modules\Content\Models\MenuLink;
use App\Modules\Content\Services\MenuSitus;
use Illuminate\Database\Seeder;

/**
 * Susunan menu bawaan — persis menu yang dulu ditulis keras di
 * resources/js/layouts/public-layout.tsx.
 *
 * Ditanam, bukan dibiarkan di kode, supaya staf dapat menyelipkan
 * halaman statisnya DI ANTARA item bawaan dan bukan sekadar
 * menempelkannya di ujung daftar.
 *
 * TIDAK PERNAH MENIMPA. Pencariannya lewat firstOrCreate atas pasangan
 * (location, translation_key), dan baris yang sudah ada dilewatkan utuh
 * — urutannya, visibilitasnya, maupun labelnya. Itu syarat mutlak untuk
 * ikut dalam IsiBawaanSeeder, yang berjalan pada setiap deploy: tanpa
 * itu, susunan menu yang baru diatur staf kembali ke bawaan diam-diam
 * setiap kali seseorang menekan deploy. Lihat DatabaseSeederTest.
 */
class MenuBawaanSeeder extends Seeder
{
    /**
     * @var array<string, list<array{0: string, 1: string}>>
     */
    private const BAWAAN = [
        MenuLocation::Primary->value => [
            ['nav.home', 'home'],
            ['nav.schemes', 'schemes.index'],
            ['nav.batches', 'batches.index'],
            ['nav.courses', 'courses.index'],
            ['nav.mentors', 'mentors.index'],
            ['nav.partners', 'partners.index'],
            ['nav.blog', 'blog.index'],
            ['nav.gallery', 'gallery.index'],
            ['nav.about', 'about'],
            ['nav.contact', 'contact.index'],
        ],
        MenuLocation::FooterQuick->value => [
            ['nav.home', 'home'],
            ['nav.schemes', 'schemes.index'],
            ['nav.batches', 'batches.index'],
            ['footer.about_us', 'about'],
            ['nav.contact', 'contact.index'],
        ],
        MenuLocation::FooterInfo->value => [
            ['footer.events', 'events.index'],
            ['nav.corporate', 'corporate.index'],
            ['footer.mentors', 'mentors.index'],
            ['footer.partners', 'partners.index'],
            ['footer.gallery', 'gallery.index'],
            ['nav.blog', 'blog.index'],
            ['footer.verify', 'certificates.verify.form'],
            ['footer.faq', 'faq'],
        ],
    ];

    public function run(): void
    {
        foreach (self::BAWAAN as $location => $items) {
            foreach ($items as $urutan => [$kunciTerjemahan, $namaRoute]) {
                MenuLink::firstOrCreate(
                    [
                        'location' => $location,
                        'translation_key' => $kunciTerjemahan,
                    ],
                    [
                        'route_name' => $namaRoute,
                        'is_system' => true,
                        'is_published' => true,
                        /*
                         * Berjarak sepuluh, bukan satu. Staf yang ingin
                         * menyelipkan halamannya di antara dua item
                         * bawaan cukup mengetik angka di antaranya,
                         * tanpa harus menomori ulang seluruh daftar
                         * lebih dulu.
                         */
                        'sort_order' => ($urutan + 1) * 10,
                    ],
                );
            }
        }

        /*
         * Cache menu dikosongkan, selalu, meski tidak satu baris pun
         * ditulis barusan.
         *
         * Dua alasan terpisah. Yang pertama aturan biasa: siapa pun
         * yang menulis baris menu wajib mengosongkan cache-nya, dan
         * seeder inilah satu-satunya penulis yang dulu tidak
         * melakukannya — tautan bawaan yang baru ditambahkan ke
         * BAWAAN tersimpan rapi di basis data namun tidak pernah
         * muncul di situs.
         *
         * Yang kedua lebih tajam. Isinya disimpan dengan
         * rememberForever, dan BENTUKNYA ditentukan kode yang ikut
         * berganti pada setiap deploy. Entri yang ditulis kode lama
         * lalu dibaca kode baru menyajikan bentuk yang tidak lagi
         * dikenali layout — ketika submenu ditambahkan, entri lama
         * tidak punya kunci `children` sama sekali dan menu di SETIAP
         * halaman publik berhenti tergambar. Seeder ini berjalan tanpa
         * syarat pada setiap deploy, sehingga di sinilah jendela itu
         * ditutup. Jangan lepaskan ia dari IsiBawaanSeeder.
         *
         * Polanya sudah pernah menggigit proyek ini lewat tabel
         * pengaturan; dari sanalah perintah platform:flush-settings
         * lahir.
         */
        app(MenuSitus::class)->kosongkanCache();
    }
}
