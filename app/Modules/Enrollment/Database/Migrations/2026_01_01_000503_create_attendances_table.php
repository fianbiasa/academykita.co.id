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
         * Kehadiran seorang peserta pada satu sesi batch.
         *
         * Tabelnya berada di modul Enrollment, bukan Scheduling: ia
         * menautkan sesi dengan pendaftaran, dan hanya Enrollment yang
         * boleh menyentuh keduanya menurut peta ketergantungan modul.
         */
        Schema::create('attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('absent');
            $table->dateTime('checked_in_at')->nullable();
            $table->string('method', 20)->default('manual');
            $table->string('note', 200)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Satu catatan per peserta per sesi. Pencatatan massal yang
            // dijalankan dua kali memperbarui, bukan menggandakan.
            $table->unique(['batch_session_id', 'enrollment_id']);
            $table->index(['enrollment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
