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
 * Kode unik pada nominal transfer manual.
 *
 * Dua peserta yang mendaftar pelatihan yang sama mentransfer nominal yang
 * persis sama. Mutasi rekening tidak menyebutkan nomor invoice, jadi staf
 * mencocokkannya dengan menunggu bukti transfer diunggah — padahal
 * sebagian peserta tidak pernah mengunggahnya, dan uangnya menggantung.
 *
 * Tiga digit di ekor nominal membuat tiap tagihan punya angka sendiri:
 * Rp 2.500.173 dan Rp 2.500.241 dapat dibedakan langsung dari mutasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedSmallInteger('unique_code')->nullable()->after('total_amount');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn('unique_code');
        });
    }
};
