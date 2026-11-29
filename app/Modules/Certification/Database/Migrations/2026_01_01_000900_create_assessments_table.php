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
        /*
         * Uji kompetensi. Hasil akhirnya menentukan terbit tidaknya
         * sertifikat kompetensi, sehingga barisnya tidak pernah dihapus
         * bersama asesornya — hanya kehilangan tautan.
         */
        Schema::create('assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20)->default('asesmen');
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('conducted_at')->nullable();
            $table->string('method', 20)->default('tatap_muka');
            $table->string('result', 20)->default('pending');
            $table->decimal('score', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('lsp_name', 150)->nullable();
            $table->string('lsp_registration_number', 80)->nullable();
            $table->timestamp('recommended_at')->nullable();
            $table->timestamps();

            $table->index(['enrollment_id', 'result']);
            $table->index(['assessor_id', 'conducted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
