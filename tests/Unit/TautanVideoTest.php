<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Unit;

use App\Support\TautanVideo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Terjemahan tautan video menjadi alamat sematan.
 *
 * Staf menempel apa pun yang ada di bilah alamat peramban, dan tidak
 * satu pun bentuk itu dapat disemat apa adanya.
 */
class TautanVideoTest extends TestCase
{
    /**
     * @return list<array{string, string}>
     */
    public static function tautanYoutube(): array
    {
        return [
            ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            ['https://youtube.com/watch?list=PL1&v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            ['https://youtu.be/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            ['https://youtu.be/dQw4w9WgXcQ?t=42', 'dQw4w9WgXcQ'],
            ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            ['https://www.youtube.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            ['https://www.youtube.com/live/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
        ];
    }

    #[Test]
    #[DataProvider('tautanYoutube')]
    public function segala_bentuk_tautan_youtube_menjadi_satu_alamat_sematan(string $url, string $id): void
    {
        $this->assertSame(
            "https://www.youtube-nocookie.com/embed/{$id}",
            TautanVideo::sematan($url),
        );
    }

    /**
     * nocookie, bukan youtube.com biasa: pemutar bawaan memasang cookie
     * pelacak pada setiap pengunjung yang sekadar membuka halamannya.
     */
    #[Test]
    public function sematan_youtube_memakai_domain_tanpa_cookie(): void
    {
        $this->assertStringContainsString(
            'youtube-nocookie.com',
            (string) TautanVideo::sematan('https://youtu.be/dQw4w9WgXcQ'),
        );
    }

    /**
     * @return list<array{string}>
     */
    public static function tautanDrive(): array
    {
        return [
            ['https://drive.google.com/file/d/1A2b3C4d5E6f7G8h9I0j/view?usp=sharing'],
            ['https://drive.google.com/open?id=1A2b3C4d5E6f7G8h9I0j'],
        ];
    }

    #[Test]
    #[DataProvider('tautanDrive')]
    public function tautan_google_drive_menjadi_alamat_pratinjau(string $url): void
    {
        $this->assertSame(
            'https://drive.google.com/file/d/1A2b3C4d5E6f7G8h9I0j/preview',
            TautanVideo::sematan($url),
        );
    }

    /**
     * @return list<array{string|null}>
     */
    public static function tautanAsing(): array
    {
        return [
            [null],
            [''],
            ['   '],
            ['bukan tautan'],
            ['https://contoh.id/video.mp4'],
            ['https://vimeo.com/123456789'],
            // Mirip YouTube tetapi bukan: tidak boleh lolos.
            ['https://youtube.com.penipu.id/watch?v=dQw4w9WgXcQ'],
        ];
    }

    /**
     * Null berarti halaman tidak menampilkan pemutar sama sekali — lebih
     * jujur daripada iframe yang pasti gagal dan meninggalkan kotak
     * hitam di tengah halaman.
     */
    #[Test]
    #[DataProvider('tautanAsing')]
    public function tautan_yang_tidak_dikenali_menghasilkan_null(?string $url): void
    {
        $this->assertNull(TautanVideo::sematan($url));
        $this->assertFalse(TautanVideo::dikenali($url));
    }

    #[Test]
    public function sampul_hanya_tersedia_untuk_youtube(): void
    {
        $this->assertSame(
            'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg',
            TautanVideo::sampul('https://youtu.be/dQw4w9WgXcQ'),
        );

        $this->assertNull(TautanVideo::sampul(
            'https://drive.google.com/file/d/1A2b3C4d5E6f7G8h9I0j/view',
        ));
    }
}
