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
 * Jejak pesan WhatsApp keluar.
 *
 * Setara email_messages, dan ada dengan alasan yang sama: tanpa catatan
 * ini, satu-satunya cara mengetahui sebuah pengingat terkirim atau tidak
 * adalah bertanya kepada peserta.
 *
 * Isi pesannya TIDAK disimpan. Yang perlu ditelusuri staf adalah apakah
 * sesuatu terkirim, ke siapa, dan kapan — bukan bunyinya. Menyimpannya
 * hanya menambah salinan data pribadi yang harus dijaga.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $table): void {
            $table->id();

            // Nomor dalam bentuk baku 628…, bukan apa adanya dari formulir.
            $table->string('to', 20);

            $table->string('purpose', 60)->nullable();
            $table->string('provider_message_id', 100)->nullable();
            $table->string('status', 20);
            $table->string('failure_reason', 250)->nullable();

            /*
             * Kunci idempotensi dijaga di sisi KITA, bukan di penyedia.
             * WaSend tidak menyediakan idempotency-key, sehingga tanpa
             * indeks unik ini satu percobaan ulang antrean akan mengirim
             * pesan kedua ke nomor yang sama.
             */
            $table->string('idempotency_key', 120)->nullable()->unique();

            $table->nullableMorphs('related', 'wa_messages_related_idx');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index('to');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
