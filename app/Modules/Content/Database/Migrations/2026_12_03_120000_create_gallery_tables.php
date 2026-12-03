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
 * Galeri pelatihan: foto dokumentasi, dikelompokkan per penyelenggaraan.
 *
 * Dua tabel, bukan satu. Foto yang berdiri sendiri memaksa pengunjung
 * menebak mana yang berasal dari pelatihan yang sama, dan memaksa staf
 * mengetik ulang tanggal serta tempatnya pada setiap berkas yang
 * diunggah.
 *
 * Tidak ada kolom sampul. Sampul album adalah foto pertamanya menurut
 * urutan — kolom tersendiri hanya melahirkan album yang sampulnya
 * menampilkan foto yang sudah dihapus dari dalamnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_albums', function (Blueprint $table): void {
            /*
             * Tautan ke skema bersifat opsional dan `nullOnDelete`.
             * Dokumentasi pelatihan yang sudah berlangsung tetap sah
             * sebagai arsip meskipun skemanya kemudian dipensiunkan —
             * menghapus fotonya bersama skema berarti membuang bukti
             * kegiatan yang benar-benar terjadi.
             */
            $table->id();
            $table->foreignId('training_scheme_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 200);
            $table->string('slug', 210)->unique();
            $table->text('description')->nullable();
            $table->date('held_on')->nullable();
            $table->string('location', 160)->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'held_on']);
        });

        Schema::create('gallery_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gallery_album_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('caption', 200)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['gallery_album_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_photos');
        Schema::dropIfExists('gallery_albums');
    }
};
