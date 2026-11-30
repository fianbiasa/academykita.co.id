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

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();

            /*
             * Pelakunya boleh kosong: sebagian tindakan dijalankan antrean
             * atau penjadwal, bukan manusia. Dibuat nullOnDelete agar jejak
             * audit tetap utuh ketika akunnya dihapus — justru pada kasus
             * itulah catatannya paling dibutuhkan.
             */
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // Nama pelaku disalin saat pencatatan. Akun yang kemudian
            // dihapus atau berganti nama tidak boleh mengaburkan siapa yang
            // melakukan apa.
            $table->string('actor_name', 150)->nullable();

            $table->string('action', 80);
            $table->nullableMorphs('subject');
            $table->string('description', 300)->nullable();

            // Nilai sebelum/sesudah. Rahasia TIDAK pernah masuk ke sini.
            $table->json('properties')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 300)->nullable();

            /*
             * Hanya created_at. Baris jejak audit tidak pernah disunting —
             * menyediakan updated_at justru mengisyaratkan sebaliknya.
             */
            $table->timestamp('created_at')->nullable()->index();

            $table->index('user_id');
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
