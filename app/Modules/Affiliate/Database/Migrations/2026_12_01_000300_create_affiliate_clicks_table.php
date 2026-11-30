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
 * Klik pada tautan rujukan afiliat.
 *
 * Satu baris per pembukaan halaman yang membawa `?ref=`. Tanpa tabel
 * ini, afiliat hanya melihat komisinya — ia tidak tahu apakah tautannya
 * sepi atau ramai tetapi tidak berujung pendaftaran, dan karena itu
 * tidak tahu apa yang harus diperbaiki.
 *
 * TIDAK menyimpan alamat IP maupun user agent apa adanya. Yang disimpan
 * hanya sidik jari berupa hash harian, cukup untuk menghitung pengunjung
 * unik hari itu dan tidak dapat dipakai menelusuri seseorang lintas hari.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliate_clicks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();

            $table->string('landing_path', 255);

            /*
             * Asal kedatangan, sudah disederhanakan menjadi nama yang
             * terbaca: whatsapp, instagram, facebook, google, langsung.
             * Alamat perujuk penuh tidak disimpan — di dalamnya kerap
             * ada parameter pencarian dan pengenal sesi milik situs lain.
             */
            $table->string('source', 60)->default('langsung');
            $table->string('device', 20)->default('lainnya');

            // sha256(IP + user agent + garam harian). Berganti tiap hari,
            // sehingga tidak dapat dipakai mengikuti seseorang lintas hari.
            $table->char('visitor_hash', 64);

            $table->timestamp('created_at')->useCurrent();

            $table->index(['affiliate_id', 'created_at']);
            $table->index(['affiliate_id', 'visitor_hash'], 'affiliate_clicks_unik_idx');
            $table->index(['affiliate_id', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_clicks');
    }
};
