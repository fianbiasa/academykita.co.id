<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Tests\Feature;

use App\Modules\Content\Models\Testimonial;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Testimoni berhalaman sendiri, dengan video.
 *
 * Yang dijaga paling ketat: tautan video TIDAK pernah sampai ke
 * peramban apa adanya. Yang dikirim selalu alamat sematan yang sudah
 * diterjemahkan server — supaya tidak ada apa pun yang diketik staf
 * dirender mentah ke dalam iframe.
 */
class TestimoniVideoTest extends TestCase
{
    use RefreshDatabase;

    private const YOUTUBE = 'https://youtu.be/dQw4w9WgXcQ';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function slug_terbit_sendiri_dari_nama(): void
    {
        $t = Testimonial::factory()->create(['name' => 'Budi Santoso']);

        $this->assertSame('budi-santoso', $t->slug);
    }

    /**
     * Dua alumni bernama sama tetap mendapat alamat berbeda. Tanpa itu
     * penyimpanan kedua gagal pada indeks uniknya, dan staf hanya
     * melihat galat basis data yang tidak menjelaskan apa pun.
     */
    #[Test]
    public function nama_yang_sama_tetap_mendapat_alamat_berbeda(): void
    {
        $a = Testimonial::factory()->create(['name' => 'Budi Santoso']);
        $b = Testimonial::factory()->create(['name' => 'Budi Santoso']);

        $this->assertNotSame($a->slug, $b->slug);
        $this->assertStringStartsWith('budi-santoso', (string) $b->slug);
    }

    #[Test]
    public function halaman_testimoni_terbuka_untuk_umum(): void
    {
        $t = Testimonial::factory()->create(['is_published' => true]);

        $this->get(route('testimonials.show', $t))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/testimonials/show')
                ->where('testimonial.name', $t->name));
    }

    #[Test]
    public function testimoni_yang_belum_terbit_tidak_dapat_dibuka(): void
    {
        $t = Testimonial::factory()->create(['is_published' => false]);

        $this->get(route('testimonials.show', $t))->assertNotFound();
    }

    /**
     * Pagar yang sebenarnya.
     */
    #[Test]
    public function tautan_video_diterjemahkan_sebelum_dikirim_ke_peramban(): void
    {
        $t = Testimonial::factory()->create([
            'is_published' => true,
            'video_url' => self::YOUTUBE,
        ]);

        $this->get(route('testimonials.show', $t))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('testimonial.videoEmbed', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
                ->etc());
    }

    #[Test]
    public function testimoni_tanpa_video_mengirim_null_bukan_alamat_rusak(): void
    {
        $t = Testimonial::factory()->create(['is_published' => true, 'video_url' => null]);

        $this->get(route('testimonials.show', $t))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('testimonial.videoEmbed', null)->etc());
    }

    #[Test]
    public function beranda_mengirim_slug_dan_penanda_video(): void
    {
        Testimonial::factory()->create([
            'is_published' => true,
            'video_url' => self::YOUTUBE,
        ]);

        /*
         * testimonials dikirim tertunda, jadi harus diminta seperti yang
         * dilakukan peramban: permintaan susulan Inertia. Diperiksa lewat
         * JSON-nya karena assertInertia menolak respons parsial.
         */
        $this->get(route('home'), [
            'X-Inertia' => 'true',
            'X-Inertia-Partial-Component' => 'public/home',
            'X-Inertia-Partial-Data' => 'testimonials',
        ])
            ->assertOk()
            ->assertJsonPath('props.testimonials.0.slug', fn (?string $slug): bool => filled($slug))
            ->assertJsonPath('props.testimonials.0.has_video', true);
    }

    #[Test]
    public function tautan_video_yang_tidak_dikenali_ditolak_saat_disimpan(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.testimonials.store'), [
                'name' => 'Budi',
                'content' => str_repeat('a', 30),
                'video_url' => 'https://vimeo.com/123456789',
            ])
            ->assertSessionHasErrors('video_url');
    }
}
