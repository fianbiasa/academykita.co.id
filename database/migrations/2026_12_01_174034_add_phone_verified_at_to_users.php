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
 * Nomor WhatsApp yang sudah terbukti milik pemiliknya.
 *
 * Pendaftaran peserta kini membuktikan kontaknya lewat kode WhatsApp,
 * bukan tautan email. Alasannya praktis: nomor WhatsApp sudah wajib
 * diisi, kodenya dimasukkan di halaman yang sama tanpa peserta perlu
 * keluar membuka inbox, dan ia tidak bergantung pada pengiriman email
 * yang pernah macet berjam-jam.
 *
 * Kolomnya terpisah dari email_verified_at dan tidak boleh menggantikannya.
 * Menandai email "terverifikasi" karena nomornya terbukti adalah kebohongan
 * yang mahal: alamat salah ketik baru ketahuan ketika sertifikat tidak
 * pernah sampai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('phone_verified_at');
        });
    }
};
