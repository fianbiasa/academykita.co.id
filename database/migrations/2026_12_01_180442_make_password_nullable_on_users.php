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
 * Akun peserta tidak lagi punya kata sandi.
 *
 * Peserta mendaftar sekali dan masuk beberapa kali setahun. Sandi yang
 * dibuat sambil lalu di tengah pendaftaran hampir pasti terlupa sebelum
 * dipakai, dan yang tersisa hanyalah satu rahasia lagi yang bisa bocor.
 * Mereka masuk dengan kode WhatsApp — nomor yang sudah terbukti saat
 * mendaftar.
 *
 * Kolomnya dibuat nullable, bukan diisi nilai acak. Null berarti "akun ini
 * memang tidak punya sandi"; hash acak berarti "ada sandi, tapi tidak ada
 * yang tahu" — tidak dapat dibedakan dari akun yang sandinya rusak.
 *
 * Pemilik dan staf tetap bersandi: mereka masuk tiap hari dan memegang
 * kendali atas uang serta data peserta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('password')->nullable(false)->change();
        });
    }
};
