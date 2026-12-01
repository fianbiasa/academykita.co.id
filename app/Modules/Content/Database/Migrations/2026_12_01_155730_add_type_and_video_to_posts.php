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
 * Artikel mendapat jenis.
 *
 * Artikel video yang isinya hanya satu tautan tampil ganjil sebagai
 * artikel teks biasa. Dengan jenis yang dinyatakan, halamannya dapat
 * menaruh videonya lebih dulu, dan daftarnya dapat menandainya.
 *
 * Bawaannya teks: seluruh artikel yang sudah ada memang artikel teks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->string('type', 20)->default('text')->after('slug');
            $table->string('video_url', 500)->nullable()->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn(['type', 'video_url']);
        });
    }
};
