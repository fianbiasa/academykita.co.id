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
        Schema::create('courses', function (Blueprint $table): void {
            $table->id();

            // Kelas biasanya menyertai satu skema, tetapi boleh berdiri
            // sendiri — misalnya kelas pengantar gratis. Skema yang dihapus
            // tidak boleh ikut menghapus kelasnya.
            $table->foreignId('training_scheme_id')->nullable()->constrained()->nullOnDelete();

            $table->string('title', 200);
            $table->string('slug', 210)->unique();
            $table->string('summary', 300)->nullable();
            $table->longText('description')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->string('level', 20)->default('dasar');
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->string('access_type', 20)->default('enrolled_only');
            $table->decimal('price', 12, 2)->nullable();

            // Null berarti akses selamanya.
            $table->unsignedSmallInteger('access_duration_days')->nullable();
            $table->unsignedTinyInteger('passing_score')->nullable();

            $table->boolean('requires_sequential')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'access_type']);
        });

        Schema::create('course_modules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('summary')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['course_id', 'sort_order']);
        });

        Schema::create('lessons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_module_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('slug', 210);
            $table->string('type', 20)->default('text');
            $table->longText('content')->nullable();
            $table->string('video_provider', 20)->nullable();
            $table->string('video_url')->nullable();
            $table->string('video_path')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('external_url')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();

            // Pelajaran pratinjau dapat dibuka tanpa mendaftar — alat
            // pemasaran, bukan kebocoran akses.
            $table->boolean('is_preview')->default(false);

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            /*
             * Slug wajib unik dalam satu course, bukan hanya dalam satu
             * modul, karena URL pelajaran berbentuk /kelas/{course}/{lesson}.
             * Basis data hanya dapat menjamin tingkat modul tanpa menyalin
             * course_id ke sini — dan salinan itu bisa melenceng ketika
             * sebuah modul dipindahkan antar course. Keunikan tingkat course
             * karena itu ditegakkan aturan validasi, dengan indeks di bawah
             * sebagai jaring terakhir.
             */
            $table->unique(['course_module_id', 'slug']);
            $table->index(['course_module_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lessons');
        Schema::dropIfExists('course_modules');
        Schema::dropIfExists('courses');
    }
};
