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
 * Jejak pengingat berkas.
 *
 * Berkas kini dikumpulkan SETELAH pembayaran, dan konsekuensinya sudah
 * dapat ditebak: akan ada peserta yang sudah membayar lalu lupa
 * mengunggah KTP, ijazah, dan pas fotonya. Staf tidak dapat
 * memverifikasinya, dan ia baru ketahuan ketika pelatihannya sudah dekat.
 *
 * Dua kolom, bukan satu penanda. Satu pengingat mudah terlewat; pengingat
 * tanpa batas berubah menjadi gangguan. Hitungannya yang menentukan kapan
 * berhenti, waktunya yang menentukan kapan boleh mengulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->unsignedTinyInteger('doc_reminder_count')
                ->default(0)
                ->after('wa_reminder_sent_at');

            $table->timestamp('doc_reminder_at')
                ->nullable()
                ->after('doc_reminder_count');
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropColumn(['doc_reminder_count', 'doc_reminder_at']);
        });
    }
};
