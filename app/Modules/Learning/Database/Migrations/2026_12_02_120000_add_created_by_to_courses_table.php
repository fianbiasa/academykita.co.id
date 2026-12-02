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
 * Mencatat siapa yang membuat sebuah kelas online.
 *
 * Diperlukan sejak mentor boleh membuat kelasnya sendiri. Kewenangan
 * mentor atas kuis selama ini ditelusuri lewat batch — kelas → skema →
 * batch → pengajarnya — dan penelusuran itu tidak akan pernah
 * menemukan kelas yang baru saja ia buat sendiri, apalagi kelas mandiri
 * yang tidak bertaut skema mana pun. Tanpa kolom ini, mentor membuat
 * kelas lalu seketika kehilangan hak menyentuhnya.
 *
 * Kolom ini juga yang menjaga batas modul tetap utuh: Learning tidak
 * boleh mengimpor Scheduling, sehingga penyaringan daftar kelas milik
 * mentor tidak dapat memakai penelusuran batch sama sekali.
 *
 * `nullOnDelete`: kelas tidak boleh ikut lenyap ketika akun pembuatnya
 * dihapus. Materinya milik KITA, bukan milik orangnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->foreignId('created_by')->nullable()->after('is_published')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('created_by');
        });
    }
};
