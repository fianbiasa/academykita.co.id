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
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_number', 40)->unique();

            // Polimorfik: pendaftaran pelatihan maupun pendaftaran event
            // memakai alur pembayaran yang sama persis.
            $table->morphs('payable');

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 20)->default('manual');
            $table->string('method', 40)->nullable();
            $table->string('method_label', 80)->nullable();
            $table->decimal('amount', 12, 2);
            $table->decimal('fee_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->string('status', 30)->default('pending');
            $table->string('merchant_order_id', 60)->nullable()->unique();
            $table->string('gateway_reference', 80)->nullable();
            $table->string('payment_url')->nullable();
            $table->string('va_number', 40)->nullable();
            $table->text('qris_payload')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('refunded_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('raw_response')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('payment_proofs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name', 255);
            $table->string('sender_name', 150);
            $table->string('sender_bank', 80)->nullable();
            $table->dateTime('transferred_at')->nullable();
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('rejection_reason', 250)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['payment_id', 'status']);
        });

        /*
         * Log mentah setiap callback gateway.
         *
         * Dipakai untuk idempotensi — callback yang sama tidak boleh
         * melunasi tagihan dua kali — sekaligus jejak audit saat terjadi
         * sengketa dengan penyedia pembayaran.
         */
        Schema::create('payment_callbacks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 30);
            $table->string('merchant_order_id', 60)->nullable();
            $table->string('signature', 200)->nullable();
            $table->boolean('is_signature_valid')->default(false);
            $table->json('payload');
            $table->string('ip_address', 45)->nullable();
            $table->string('status', 30)->default('received');
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('merchant_order_id');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_callbacks');
        Schema::dropIfExists('payment_proofs');
        Schema::dropIfExists('payments');
    }
};
