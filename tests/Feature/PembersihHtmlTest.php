<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Content\Models\Post;
use App\Modules\Platform\Contracts\HtmlSanitizer;
use App\Modules\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * HTML dari editor dibersihkan sebelum disimpan.
 *
 * Isinya dirender dengan `dangerouslySetInnerHTML`. Hanya Owner dan Staf
 * yang dapat menulisnya, sehingga yang dicegah bukan serangan dari luar
 * melainkan ESKALASI: staf berniat buruk — atau staf yang akunnya diambil
 * alih — menyisipkan skrip yang berjalan di peramban Owner dan bertindak
 * atas namanya.
 */
class PembersihHtmlTest extends TestCase
{
    use RefreshDatabase;

    private function bersih(string $html): ?string
    {
        return app(HtmlSanitizer::class)->clean($html);
    }

    #[Test]
    public function tag_script_dibuang(): void
    {
        $hasil = $this->bersih('<p>Halo</p><script>alert(1)</script>');

        $this->assertStringNotContainsString('<script', (string) $hasil);
        $this->assertStringContainsString('<p>Halo</p>', (string) $hasil);
    }

    /**
     * Yang paling mudah terlewat. Membuang tag <script> saja tidak cukup:
     * penangan peristiwa inline berjalan tanpa satu pun tag skrip.
     */
    #[Test]
    public function penangan_peristiwa_inline_dibuang(): void
    {
        $hasil = (string) $this->bersih('<p onclick="alert(1)" onmouseover="x()">Teks</p>');

        $this->assertStringNotContainsString('onclick', $hasil);
        $this->assertStringNotContainsString('onmouseover', $hasil);
    }

    /**
     * Juga mudah terlewat: href boleh ada, tetapi skemanya tidak bebas.
     */
    #[Test]
    public function tautan_javascript_dibuang(): void
    {
        $hasil = (string) $this->bersih('<a href="javascript:alert(1)">Klik</a>');

        $this->assertStringNotContainsString('javascript:', $hasil);
    }

    #[Test]
    public function iframe_dan_objek_dibuang(): void
    {
        $hasil = (string) $this->bersih('<iframe src="https://jahat.test"></iframe><object data="x"></object>');

        $this->assertStringNotContainsString('<iframe', $hasil);
        $this->assertStringNotContainsString('<object', $hasil);
    }

    #[Test]
    public function markup_yang_sah_dipertahankan(): void
    {
        $hasil = (string) $this->bersih(
            '<h2>Judul</h2><p><strong>Tebal</strong> dan <em>miring</em></p>'
            .'<ul><li>Satu</li></ul><a href="https://kemnaker.go.id">Kemnaker</a>',
        );

        foreach (['<h2>', '<strong>', '<em>', '<ul>', '<li>', 'https://kemnaker.go.id'] as $potongan) {
            $this->assertStringContainsString($potongan, $hasil);
        }
    }

    /**
     * Tautan keluar tidak boleh membawa serta tab aslinya.
     */
    #[Test]
    public function tautan_diberi_rel_aman(): void
    {
        $this->assertStringContainsString(
            'rel="noopener noreferrer"',
            (string) $this->bersih('<a href="https://contoh.test">Luar</a>'),
        );
    }

    /**
     * Pagar yang sebenarnya: lewat permintaan HTTP nyata, bukan hanya
     * memanggil servisnya langsung. Yang diuji adalah bahwa TIDAK ADA
     * jalan dari formulir ke basis data yang melewati pembersih.
     */
    #[Test]
    public function artikel_tersimpan_tanpa_skrip(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('admin.posts.store'), [
            'title' => 'Regulasi K3 Terbaru',
            'slug' => 'regulasi-k3-terbaru',
            'content' => '<p>Isi sah.</p><script>fetch("/admin/pengguna")</script>',
            'status' => 'draft',
        ])->assertSessionHasNoErrors();

        $post = Post::sole();

        $this->assertStringNotContainsString('<script', $post->content);
        $this->assertStringContainsString('Isi sah.', $post->content);
    }
}
