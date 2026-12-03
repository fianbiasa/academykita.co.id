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
 * Menu bertingkat: satu tautan dapat menampung tautan lain di bawahnya.
 *
 * Menu utama sudah berisi sepuluh item dan masih akan bertambah setiap
 * kali staf membuat halaman statis baru. Pada lebar laptop baris itu
 * sudah mepet; item kesebelas membuatnya patah ke bawah. Mengelompokkan
 * — "Tentang" memuat Pengajar, Mitra, Galeri — adalah satu-satunya cara
 * menambah tautan tanpa menambah lebar.
 *
 * `nullOnDelete`, bukan `cascadeOnDelete`: tautan anak tidak boleh ikut
 * lenyap tanpa jejak ketika induknya dihapus. Yang terjadi, anaknya
 * naik menjadi item tingkat atas — terlihat, dan dapat dirapikan. Di
 * layar admin, menghapus induk yang masih berisi anak memang sudah
 * ditolak lebih dulu; baris ini yang menjaga bila suatu saat ada yang
 * menghapus langsung dari basis data.
 *
 * Kedalamannya dibatasi dua tingkat, ditegakkan di request validation:
 * tidak ada desain untuk tingkat ketiga, dan menu tiga tingkat praktis
 * mustahil dibuka di layar sentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_links', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->after('location')
                ->constrained('menu_links')->nullOnDelete();

            /*
             * Indeks lama ['location', 'sort_order'] tetap dipakai untuk
             * membaca seluruh isi satu tempat sekaligus. Yang ini untuk
             * mengambil anak-anak satu induk tanpa memindai tabel.
             */
            $table->index(['parent_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::table('menu_links', function (Blueprint $table): void {
            $table->dropIndex(['parent_id', 'sort_order']);
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
