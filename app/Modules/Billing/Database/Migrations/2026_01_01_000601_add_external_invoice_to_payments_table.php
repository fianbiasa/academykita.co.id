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
 * Rujukan ke invoice yang diterbitkan di kirim.id.
 *
 * Nomor invoice kita sendiri tetap menjadi acuan; kolom-kolom ini hanya
 * menyimpan tautan agar peserta dapat membuka dan mengunduh PDF resminya.
 * Nilainya boleh kosong: integrasi bisa saja belum dikonfigurasi, dan
 * penerbitan invoice tidak pernah menjadi syarat pembayaran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedBigInteger('external_invoice_id')->nullable()->after('gateway_reference');
            $table->string('external_invoice_url', 500)->nullable()->after('external_invoice_id');
            $table->string('external_invoice_pdf_url', 500)->nullable()->after('external_invoice_url');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn([
                'external_invoice_id',
                'external_invoice_url',
                'external_invoice_pdf_url',
            ]);
        });
    }
};
