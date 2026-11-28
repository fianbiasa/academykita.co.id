<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Database\Seeders;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\Faq;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Partner;
use App\Modules\Content\Models\Post;
use App\Modules\Content\Models\PostCategory;
use App\Modules\Content\Models\Tag;
use App\Modules\Content\Models\Testimonial;
use App\Modules\Corporate\Models\Company;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Konten contoh untuk lingkungan pengembangan.
 *
 * Seeder ini memadukan Catalog, Scheduling, Corporate, dan Content sekaligus,
 * sehingga tinggal di composition root — bukan di dalam salah satu modul.
 *
 * Seeder ini TIDAK mengarang deskripsi atau harga skema pelatihan — data itu
 * harus datang dari KITA. Yang dibuat di sini hanya batch, artikel, FAQ,
 * halaman statis, dan testimoni agar seluruh halaman publik dapat diuji.
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoContentSeeder tidak boleh dijalankan di produksi.');
        }

        $this->seedBatches();
        $this->seedBlog();
        $this->seedFaqs();
        $this->seedPages();
        $this->seedTestimonials();
        $this->seedPartners();
    }

    private function seedBatches(): void
    {
        $schemes = TrainingScheme::published()->get();

        foreach ($schemes->take(8) as $index => $scheme) {
            Batch::factory()
                ->for($scheme, 'scheme')
                ->when($index % 3 === 0, fn ($f) => $f->withEarlyBird())
                ->create([
                    'code' => Str::upper($scheme->code).'-2026-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                    'status' => BatchStatus::Open,
                ]);
        }

        // Satu batch privat in-house: harus TIDAK tampil di jadwal publik.
        Batch::factory()
            ->for($schemes->first(), 'scheme')
            ->create([
                'code' => 'INHOUSE-2026-01',
                'company_id' => Company::factory()->create()->id,
            ]);
    }

    private function seedBlog(): void
    {
        $author = User::where('role', UserRole::Staff->value)->firstOrFail();

        $categories = collect([
            'Regulasi K3' => 'Pembaruan aturan dan kebijakan keselamatan kerja.',
            'Tips Lapangan' => 'Praktik baik dari lokasi kerja nyata.',
            'Sertifikasi' => 'Panduan proses uji kompetensi dan sertifikat.',
        ])->map(fn (string $description, string $name) => PostCategory::updateOrCreate(
            ['slug' => Str::slug($name)],
            ['name' => $name, 'description' => $description],
        ));

        $tags = collect(['BNSP', 'Kemnaker', 'Scaffolding', 'Alat Berat', 'Migas'])
            ->map(fn (string $name) => Tag::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            ));

        Post::factory()
            ->count(9)
            ->recycle($categories)
            ->create(['author_id' => $author->id])
            ->each(fn (Post $post) => $post->tags()->sync(
                $tags->random(2)->pluck('id')->all(),
            ));

        // Artikel draf dan terjadwal: harus TIDAK tampil di blog publik.
        Post::factory()->draft()->create(['author_id' => $author->id]);
        Post::factory()->scheduled()->create(['author_id' => $author->id]);
    }

    private function seedFaqs(): void
    {
        $faqs = [
            ['pendaftaran', 'Apa saja syarat mendaftar pelatihan?', 'Persyaratan berbeda tiap skema. Umumnya dibutuhkan KTP, ijazah terakhir, pas foto, dan surat keterangan pengalaman kerja.'],
            ['pendaftaran', 'Berapa lama proses pendaftaran?', 'Pendaftaran diproses dalam 1x24 jam kerja setelah berkas dan pembayaran diverifikasi.'],
            ['pembayaran', 'Bagaimana cara pembayaran?', 'Pembayaran dapat dilakukan melalui transfer bank ke rekening resmi KITA atau kanal pembayaran daring yang tersedia.'],
            ['pembayaran', 'Apakah bisa dibayar perusahaan?', 'Bisa. Kami menerbitkan invoice atas nama perusahaan untuk pembayaran kolektif.'],
            ['pelatihan', 'Berapa persen praktik dalam pelatihan?', 'Kurikulum KITA berbasis 70% praktik lapangan nyata.'],
            ['sertifikat', 'Berapa lama sertifikat terbit?', 'Sertifikat terbit setelah peserta dinyatakan kompeten dalam uji kompetensi, umumnya 14–30 hari kerja.'],
            ['sertifikat', 'Berapa lama masa berlaku sertifikat?', 'Umumnya 3 tahun, bergantung pada ketentuan lembaga sertifikasi penerbit.'],
        ];

        foreach ($faqs as $order => [$group, $question, $answer]) {
            Faq::updateOrCreate(
                ['question' => $question],
                ['group' => $group, 'answer' => $answer, 'sort_order' => $order, 'is_published' => true],
            );
        }
    }

    private function seedPages(): void
    {
        $pages = [
            ['Kebijakan Privasi', 'kebijakan-privasi', '<p>Halaman ini menjelaskan bagaimana KITA mengumpulkan, menggunakan, dan melindungi data pribadi peserta sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>'],
            ['Syarat & Ketentuan', 'syarat-ketentuan', '<p>Syarat dan ketentuan penggunaan layanan pelatihan dan uji kompetensi KITA.</p>'],
        ];

        foreach ($pages as [$title, $slug, $content]) {
            Page::updateOrCreate(
                ['slug' => $slug],
                ['title' => $title, 'content' => $content, 'status' => 'published'],
            );
        }
    }

    private function seedTestimonials(): void
    {
        $schemes = TrainingScheme::published()->take(3)->get();

        Testimonial::factory()
            ->count(6)
            ->recycle($schemes)
            ->create();
    }

    private function seedPartners(): void
    {
        $partners = [
            ['LSP Mitra K3 Nusantara', 'lsp', 'Lembaga Sertifikasi Profesi mitra penyelenggaraan uji kompetensi dan penyediaan asesor berlisensi BNSP.'],
            ['LPK Teknika Mandiri', 'lpk', 'Mitra pemanfaatan fasilitas praktikum alat berat, simulator K3, dan laboratorium teknis.'],
        ];

        foreach ($partners as $order => [$name, $type, $description]) {
            Partner::updateOrCreate(
                ['name' => $name],
                [
                    'type' => $type,
                    'description' => $description,
                    'mou_signed_at' => now()->subMonths(6),
                    'mou_expires_at' => now()->addYears(2),
                    'is_published' => true,
                    'sort_order' => $order,
                ],
            );
        }
    }
}
