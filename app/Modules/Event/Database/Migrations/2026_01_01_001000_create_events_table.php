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
        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 220);
            $table->string('slug', 230)->unique();
            $table->string('type', 20)->default('seminar');
            $table->longText('description')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('delivery_mode', 20)->default('offline');
            $table->string('location_name', 180)->nullable();
            $table->text('address')->nullable();
            $table->string('maps_url')->nullable();
            $table->string('online_url')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('registration_closes_at')->nullable();

            // Null berarti tanpa batas. Nol berarti nol kursi — dua hal
            // yang berbeda, jadi kolomnya sengaja nullable.
            $table->unsignedSmallInteger('quota')->nullable();

            $table->decimal('price', 12, 2)->default(0);

            /*
             * Daftar pembicara disimpan sebagai JSON, bukan tabel sendiri.
             * Pembicara event tidak dipakai ulang lintas event, tidak
             * punya alur hidup sendiri, dan tidak pernah dicari — tabel
             * terpisah hanya menambah join tanpa ada yang memerlukannya.
             */
            $table->json('speakers')->nullable();

            $table->string('status', 20)->default('draft');
            $table->string('meta_title', 180)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
