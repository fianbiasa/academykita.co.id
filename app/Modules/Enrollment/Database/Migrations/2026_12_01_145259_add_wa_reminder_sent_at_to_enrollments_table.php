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
 * Penanda tersendiri untuk pengingat WhatsApp.
 *
 * Tidak menumpang `batch_reminder_sent_at` milik pengingat email H-3.
 * Keduanya dikirim pada hari yang berbeda dengan maksud yang berbeda —
 * H-3 untuk mengurus izin dan perjalanan, H-1 sebagai pengingat
 * terakhir. Satu penanda untuk keduanya berarti yang pertama terkirim
 * membungkam yang kedua.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->timestamp('wa_reminder_sent_at')->nullable()->after('batch_reminder_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropColumn('wa_reminder_sent_at');
        });
    }
};
