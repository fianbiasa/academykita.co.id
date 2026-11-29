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
 * Menandai pengaturan yang berisi rahasia (kunci API, secret webhook).
 *
 * Nilainya dienkripsi di basis data dan tidak pernah ikut masuk cache
 * bersama, apa pun driver cache yang dipakai: isinya tidak terenkripsi dan
 * dapat dibaca siapa pun yang punya akses ke penyimpanan itu, sehingga
 * menaruh rahasia di sana membatalkan gunanya enkripsi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->boolean('is_secret')->default(false)->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn('is_secret');
        });
    }
};
