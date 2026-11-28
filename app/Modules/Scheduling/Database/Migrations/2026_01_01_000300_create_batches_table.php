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
        Schema::create('batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_scheme_id')->constrained()->restrictOnDelete();
            // Terisi berarti batch privat in-house: tidak tampil di jadwal publik.
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 40)->unique();
            $table->string('title', 200)->nullable();
            $table->string('delivery_mode', 20)->default('offline');
            $table->string('location_name', 180)->nullable();
            $table->text('address')->nullable();
            $table->string('maps_url')->nullable();
            $table->string('online_meeting_url')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->dateTime('registration_opens_at')->nullable();
            $table->dateTime('registration_closes_at')->nullable();
            $table->unsignedSmallInteger('quota');
            $table->unsignedSmallInteger('min_participants')->nullable();
            $table->decimal('price', 12, 2);
            $table->decimal('early_bird_price', 12, 2)->nullable();
            $table->date('early_bird_until')->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'start_date']);
            $table->index('training_scheme_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
