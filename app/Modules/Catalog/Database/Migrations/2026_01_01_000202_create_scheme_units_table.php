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
 * Unit kompetensi SKKNI per skema, dipakai untuk lampiran sertifikat
 * dan formulir asesmen mandiri (APL-02).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheme_units', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_scheme_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('title', 250);
            $table->unsignedTinyInteger('element_count')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheme_units');
    }
};
