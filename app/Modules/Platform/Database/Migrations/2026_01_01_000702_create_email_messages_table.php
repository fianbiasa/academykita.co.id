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
 * Catatan setiap email operasional yang dikirim.
 *
 * Tanpa tabel ini, webhook dari kirim.id hanya membawa `message_id` tanpa
 * konteks — kita tidak akan tahu email mana yang memantul, milik siapa, dan
 * terkait pendaftaran apa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('message_id', 64)->nullable()->unique();
            $table->string('to', 180);
            $table->string('subject', 255);
            $table->string('purpose', 60)->nullable();

            // Objek yang memicu email: pendaftaran, pembayaran, dan kelak
            // tiket event. Dipakai agar pantulan dapat ditampilkan di
            // halaman yang relevan bagi staf.
            $table->nullableMorphs('related');

            $table->string('status', 20)->default('queued');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('bounced_at')->nullable();
            $table->string('bounce_reason', 250)->nullable();
            $table->timestamp('complained_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('to');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_messages');
    }
};
