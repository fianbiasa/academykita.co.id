<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Susunan menu situs publik.
 *
 * Sebelum tabel ini, menu ditulis keras sebagai konstanta TypeScript.
 * Akibatnya setiap halaman statis yang dibuat staf hanya dapat dibuka
 * dengan mengetik alamatnya sendiri: ia tidak muncul di menu mana pun,
 * dan menaruhnya di sana menuntut penyuntingan kode lalu deploy ulang.
 *
 * Item bawaan ikut disimpan sebagai baris, bukan dibiarkan di kode.
 * Hanya dengan begitu staf dapat menyelipkan halamannya DI ANTARA item
 * bawaan, bukan sekadar menempelkannya di ujung — dan "meletakkan
 * posisi" memang itu yang diminta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_links', function (Blueprint $table): void {
            $table->id();
            $table->string('location', 20);

            /*
             * Label item bawaan datang dari kamus antarmuka, bukan dari
             * kolom. Situsnya dwibahasa; menyimpan teksnya di basis data
             * akan membekukan "Beranda" pada halaman berbahasa Inggris.
             */
            $table->string('translation_key', 60)->nullable();

            /*
             * Label item kustom diketik staf. Dua kolom, karena satu
             * kolom berarti tautan buatan staf menampilkan teks
             * Indonesia yang sama persis di versi Inggris situs.
             * `label_en` boleh kosong dan jatuh kembali ke `label`.
             */
            $table->string('label', 60)->nullable();
            $table->string('label_en', 60)->nullable();

            /*
             * Tujuan tautan: TEPAT SATU dari ketiganya terisi.
             * Ditegakkan di request validation, bukan di skema — SQLite
             * yang dipakai seluruh rangkaian tes tidak mengenal CHECK
             * constraint yang sama dengan MySQL produksi.
             */
            $table->string('route_name', 80)->nullable();
            $table->foreignId('page_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->string('url')->nullable();

            /*
             * Item bawaan tidak dapat dihapus, hanya disembunyikan.
             * Menghapus "Beranda" dari menu adalah kekeliruan yang tidak
             * punya tombol urung, dan menanamnya kembali menuntut deploy.
             */
            $table->boolean('is_system')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['location', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_links');
    }
};
