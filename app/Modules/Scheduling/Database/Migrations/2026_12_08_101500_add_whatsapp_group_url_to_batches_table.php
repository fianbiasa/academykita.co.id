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
 * Tautan undangan grup WhatsApp satu angkatan.
 *
 * Grupnya selalu ada — dibuat panitia setiap kali batch dibuka — tetapi
 * tautannya sebelum ini hanya beredar di percakapan pribadi staf, lalu
 * dikirim satu per satu kepada peserta yang sudah lunas. Yang terlewat
 * tidak pernah tahu grupnya ada.
 *
 * Disimpan per batch, bukan per skema: tiap angkatan punya grupnya
 * sendiri, dan tautan undangan WhatsApp dapat dicabut kapan saja.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table): void {
            $table->string('whatsapp_group_url')->nullable()->after('online_meeting_url');
        });
    }

    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table): void {
            $table->dropColumn('whatsapp_group_url');
        });
    }
};
