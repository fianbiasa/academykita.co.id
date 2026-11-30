<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lembaga sertifikasi berpindah dari enum ke tabel.
 *
 * Sebelumnya keempat lembaga (BNSP, Kemnaker, Migas, internal) adalah case
 * enum di kode, sehingga menambah lembaga baru — LSP tertentu, KAN, atau
 * kementerian lain — menuntut rilis baru. Kini dikelola staf sendiri lewat
 * panel admin.
 *
 * Slug-nya dipertahankan persis seperti nilai enum lamanya. Halaman daftar
 * skema publik menyaring lewat `?lembaga=bnsp`, dan alamat itu sudah
 * terindeks mesin pencari serta mungkin dibagikan: menggantinya akan
 * mematikan tautan yang sudah beredar.
 */
return new class extends Migration
{
    /**
     * Keempat lembaga yang sebelumnya hidup sebagai case enum, beserta
     * labelnya dari kamus dwibahasa. Ditulis di sini, bukan di seeder,
     * karena baris produksi yang sudah ada harus ikut terbawa — dan
     * seeder tidak berjalan saat deploy.
     *
     * @var list<array{string, string, string}>
     */
    private const SEED = [
        ['bnsp', 'BNSP', 'BNSP (National Certification Agency)'],
        ['kemnaker', 'Kemnaker RI', 'Kemnaker RI (Ministry of Manpower)'],
        ['migas', 'Kementerian ESDM (Migas)', 'Ministry of Energy (Oil & Gas)'],
        ['internal', 'Sertifikat KITA', 'KITA Certificate'],
    ];

    public function up(): void
    {
        Schema::create('certification_bodies', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('name_en', 120)->nullable();
            $table->string('slug', 60)->unique();
            $table->string('description', 300)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        foreach (self::SEED as $index => [$slug, $name, $nameEn]) {
            DB::table('certification_bodies')->insert([
                'name' => $name,
                'name_en' => $nameEn,
                'slug' => $slug,
                'sort_order' => $index,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('training_schemes', function (Blueprint $table): void {
            $table->foreignId('certification_body_id')
                ->nullable()
                ->after('delivery_modes')
                ->constrained()
                ->restrictOnDelete();
        });

        /*
         * Pemindahan isi. Dicocokkan lewat slug karena kolom lamanya
         * memang menyimpan nilai enum. Baris yang nilainya di luar
         * keempatnya — seharusnya tidak ada, tetapi basis data produksi
         * tidak pernah menjanjikan apa pun — jatuh ke BNSP, bawaan kolom
         * lamanya, bukan dibiarkan kosong.
         */
        $ids = DB::table('certification_bodies')->pluck('id', 'slug');

        foreach ($ids as $slug => $id) {
            DB::table('training_schemes')
                ->where('certification_body', $slug)
                ->update(['certification_body_id' => $id]);
        }

        DB::table('training_schemes')
            ->whereNull('certification_body_id')
            ->update(['certification_body_id' => $ids['bnsp']]);

        Schema::table('training_schemes', function (Blueprint $table): void {
            $table->dropColumn('certification_body');
        });
    }

    public function down(): void
    {
        Schema::table('training_schemes', function (Blueprint $table): void {
            $table->string('certification_body', 20)->default('bnsp')->after('delivery_modes');
        });

        $slugs = DB::table('certification_bodies')->pluck('slug', 'id');

        foreach ($slugs as $id => $slug) {
            DB::table('training_schemes')
                ->where('certification_body_id', $id)
                ->update(['certification_body' => $slug]);
        }

        Schema::table('training_schemes', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('certification_body_id');
        });

        Schema::dropIfExists('certification_bodies');
    }
};
