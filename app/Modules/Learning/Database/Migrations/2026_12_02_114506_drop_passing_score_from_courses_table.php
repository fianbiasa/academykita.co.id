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
 * Membuang `courses.passing_score` — kolom yang tidak pernah dibaca.
 *
 * Kolomnya divalidasi, disimpan, dan tampil sebagai "Nilai kelulusan"
 * di formulir kelas. Tidak satu pun logika membacanya: progres kelas
 * dihitung semata dari pelajaran yang diselesaikan, dan hasil kuis
 * hanya ditampilkan kepada pesertanya.
 *
 * Kolom seperti ini lebih buruk daripada kolom yang tidak ada. Admin
 * mengisinya 80, menyimpan, lalu percaya kelas itu menuntut nilai 80 —
 * padahal peserta yang gagal seluruh kuisnya tetap dianggap selesai,
 * dan sertifikatnya tetap boleh terbit.
 *
 * Nilai kelulusan per KUIS (`quizzes.passing_score`) tetap ada dan
 * tetap dipakai: ia yang menentukan lulus atau tidaknya satu percobaan,
 * dan hasilnya ditampilkan ke peserta sebagai umpan balik latihan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->dropColumn('passing_score');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table): void {
            $table->unsignedTinyInteger('passing_score')->nullable()->after('access_duration_days');
        });
    }
};
