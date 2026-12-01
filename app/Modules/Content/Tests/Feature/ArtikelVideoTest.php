<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Tests\Feature;

use App\Modules\Content\Enums\PostType;
use App\Modules\Content\Models\Post;
use App\Modules\Platform\Database\Seeders\SettingSeeder;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Artikel punya jenis: teks atau video.
 *
 * Yang dijaga paling ketat: tautan video TIDAK pernah sampai ke
 * peramban apa adanya. Yang dikirim selalu alamat sematan yang sudah
 * diterjemahkan server — supaya tidak ada apa pun yang diketik staf
 * dirender mentah ke dalam iframe.
 */
class ArtikelVideoTest extends TestCase
{
    use RefreshDatabase;

    private const YOUTUBE = 'https://youtu.be/dQw4w9WgXcQ';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
    }

    #[Test]
    public function artikel_baru_berjenis_teks_secara_bawaan(): void
    {
        $post = Post::factory()->create();

        // Dibaca ulang dari basis data: yang diuji di sini nilai bawaan
        // kolomnya, bukan apa yang kebetulan diisi pabrik.
        $this->assertSame(PostType::Text, $post->fresh()?->type);
    }

    #[Test]
    public function artikel_video_mengirim_alamat_sematan(): void
    {
        $post = Post::factory()->create([
            'type' => PostType::Video,
            'video_url' => self::YOUTUBE,
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $this->get(route('blog.show', $post))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('post.type', 'video')
                ->where('post.videoEmbed', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
                ->etc());
    }

    /**
     * Artikel video tanpa videonya bukan artikel video — ia halaman
     * kosong yang menjanjikan tontonan.
     */
    #[Test]
    public function artikel_video_wajib_menyertakan_tautannya(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.posts.store'), [
                'title' => 'Uji',
                'slug' => 'uji-video',
                'type' => 'video',
                'content' => '<p>Isi</p>',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors('video_url');
    }

    /**
     * Pembaca harus tahu sebelum mengklik bahwa yang menunggu adalah
     * tontonan, bukan bacaan.
     */
    #[Test]
    public function daftar_blog_menandai_artikel_video(): void
    {
        Post::factory()->create([
            'type' => PostType::Video,
            'video_url' => self::YOUTUBE,
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('posts.data.0.isVideo', true)
                ->etc());
    }

    #[Test]
    public function daftar_blog_tidak_menandai_artikel_teks(): void
    {
        Post::factory()->create([
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('posts.data.0.isVideo', false)
                ->etc());
    }

    #[Test]
    public function artikel_teks_tidak_menuntut_tautan_video(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post(route('admin.posts.store'), [
                'title' => 'Uji Teks',
                'slug' => 'uji-teks',
                'type' => 'text',
                'content' => '<p>Isi</p>',
                'status' => 'draft',
            ])
            ->assertSessionHasNoErrors();
    }
}
