<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use App\Modules\Content\Models\Testimonial;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Testimoni mendapat halaman sendiri.
 *
 * Selama ini ia hanya kutipan pendek yang terpotong di beranda. Slug
 * memberinya alamat yang bisa dibagikan, dan tautan video memberi isi
 * yang pantas dibuka.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table): void {
            /*
             * Nullable dulu, lalu diisi, baru dijadikan unik. Menambah
             * kolom unik yang langsung terisi kosong akan menabrak
             * dirinya sendiri pada baris kedua.
             */
            $table->string('slug', 160)->nullable()->after('name');
            $table->string('video_url', 500)->nullable()->after('content');
        });

        Testimonial::withoutEvents(function (): void {
            Testimonial::query()->get(['id', 'name'])->each(function (Testimonial $t): void {
                $t->forceFill(['slug' => Str::slug($t->name).'-'.$t->id])->save();
            });
        });

        Schema::table('testimonials', function (Blueprint $table): void {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'video_url']);
        });
    }
};
