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
        Schema::create('event_registrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();

            // Kosong berarti mendaftar sebagai tamu: event terbuka untuk
            // umum, dan memaksa membuat akun hanya menurunkan pendaftar.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            /*
             * Kode tiket acak, bukan id berurutan. Kode ini tercetak pada
             * QR dan dipakai memanggil endpoint check-in; berurutan, satu
             * tiket yang bocor membuka seluruh daftar tiket lainnya.
             */
            $table->string('ticket_code', 20)->unique();

            $table->string('name', 150);
            $table->string('email', 180);
            $table->string('phone', 25)->nullable();
            $table->string('company_name', 180)->nullable();
            $table->string('job_title', 120)->nullable();
            $table->string('status', 20)->default('registered');
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            /*
             * Satu email satu kursi per event. Ditegakkan di basis data,
             * bukan hanya divalidasi: dua pengiriman form yang berangkat
             * bersamaan sama-sama lolos pemeriksaan "sudah terdaftar?".
             */
            $table->unique(['event_id', 'email']);

            $table->index(['event_id', 'status']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_registrations');
    }
};
