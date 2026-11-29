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
        Schema::create('certificates', function (Blueprint $table): void {
            $table->id();
            $table->string('certificate_number', 60)->unique();

            /*
             * Token acak, bukan id berurutan. URL verifikasi publik
             * tercetak pada QR sertifikat: id berurutan membuat seluruh
             * sertifikat yang pernah terbit dapat ditelusuri satu per satu
             * oleh siapa pun.
             */
            $table->string('verification_token', 32)->unique();

            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete();

            /*
             * Untuk sertifikat kelas online murni. Tanpa relasi Eloquent:
             * Certification tidak boleh mengimpor Learning, dan jalur itu
             * belum dikerjakan.
             */
            $table->foreignId('course_enrollment_id')->nullable()->constrained()->nullOnDelete();

            $table->foreignId('training_scheme_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20)->default('pelatihan');
            $table->string('issuer', 20)->default('kita');
            $table->string('issuer_name', 180)->nullable();

            /*
             * Disalin saat terbit, bukan dibaca ulang dari tabel induknya.
             * Sertifikat adalah dokumen hukum: isinya harus mencerminkan
             * keadaan saat diterbitkan, dan tidak boleh ikut berubah ketika
             * peserta mengganti namanya atau staf menyunting nama skema.
             */
            $table->string('holder_name', 180);
            $table->string('holder_nik', 16)->nullable();
            $table->string('scheme_name', 200);

            $table->date('issued_at');
            $table->date('valid_until')->nullable();
            $table->string('file_path')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('revoked_at')->nullable();
            $table->string('revocation_reason', 250)->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            /*
             * Penjaga sebenarnya atas penerbitan ganda. IssueCertificate
             * memeriksa lebih dulu agar pesannya ramah, tetapi dua
             * permintaan yang berangkat bersamaan sama-sama lolos
             * pemeriksaan itu — hanya indeks ini yang menolak yang kedua.
             */
            $table->unique(['enrollment_id', 'type']);

            $table->index(['user_id', 'status']);
            $table->index(['status', 'valid_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
