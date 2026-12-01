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
 * Daftar unit kurikulum dalam bahasa Inggris.
 *
 * Lampiran sertifikat mencantumkan kurikulum dwibahasa, karena alumni
 * memakainya melamar ke perusahaan asing dan proyek lepas pantai. Sisi
 * Indonesianya sudah ada di learning_outcomes; yang ini pasangannya.
 *
 * Disimpan di skema, bukan di batch: kurikulumnya milik skema dan sama
 * untuk setiap angkatan. Menaruhnya di batch berarti staf mengetik ulang
 * daftar yang sama setiap kali menjadwalkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_schemes', function (Blueprint $table): void {
            $table->json('learning_outcomes_en')->nullable()->after('learning_outcomes');
        });
    }

    public function down(): void
    {
        Schema::table('training_schemes', function (Blueprint $table): void {
            $table->dropColumn('learning_outcomes_en');
        });
    }
};
