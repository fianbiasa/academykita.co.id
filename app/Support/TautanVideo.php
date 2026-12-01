<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Support;

/**
 * Menerjemahkan tautan video yang ditempel staf menjadi alamat sematan.
 *
 * Staf menempel apa pun yang ada di bilah alamat peramban: tautan
 * tonton YouTube, tautan bagikan pendek, tautan Shorts, atau tautan
 * berbagi Google Drive. Tidak satu pun dari bentuk itu dapat disemat
 * apa adanya — peramban menolaknya di dalam iframe.
 *
 * Diterjemahkan di SERVER, bukan di peramban, supaya alamat yang
 * dirender sudah bersih dan sisi klien tidak perlu memercayai apa pun
 * yang diketik staf.
 */
final class TautanVideo
{
    /**
     * Alamat sematan, atau null bila tautannya tidak dikenali.
     *
     * Null berarti halaman tidak menampilkan pemutar apa pun. Itu lebih
     * jujur daripada menyemat iframe yang pasti gagal memuat dan
     * meninggalkan kotak hitam di tengah halaman.
     */
    public static function sematan(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $url = trim($url);

        $youtube = self::idYoutube($url);

        if ($youtube !== null) {
            return "https://www.youtube-nocookie.com/embed/{$youtube}";
        }

        $drive = self::idDrive($url);

        if ($drive !== null) {
            return "https://drive.google.com/file/d/{$drive}/preview";
        }

        return null;
    }

    /**
     * Gambar sampul YouTube, untuk ditampilkan sebelum pemutarnya dibuka.
     * Google Drive tidak menyediakan padanannya secara terbuka.
     */
    public static function sampul(?string $url): ?string
    {
        $id = $url === null ? null : self::idYoutube(trim($url));

        return $id === null ? null : "https://i.ytimg.com/vi/{$id}/hqdefault.jpg";
    }

    public static function dikenali(?string $url): bool
    {
        return self::sematan($url) !== null;
    }

    private static function idYoutube(string $url): ?string
    {
        $pola = [
            // youtube.com/watch?v=ID
            '~youtube\.com/watch\?(?:.*&)?v=([A-Za-z0-9_-]{11})~',
            // youtu.be/ID
            '~youtu\.be/([A-Za-z0-9_-]{11})~',
            // youtube.com/embed/ID dan /shorts/ID dan /live/ID
            '~youtube(?:-nocookie)?\.com/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{11})~',
        ];

        foreach ($pola as $satu) {
            if (preg_match($satu, $url, $cocok) === 1) {
                return $cocok[1];
            }
        }

        return null;
    }

    private static function idDrive(string $url): ?string
    {
        // drive.google.com/file/d/ID/view  dan  ...?id=ID
        if (preg_match('~drive\.google\.com/file/d/([A-Za-z0-9_-]{10,})~', $url, $cocok) === 1) {
            return $cocok[1];
        }

        if (preg_match('~drive\.google\.com/open\?(?:.*&)?id=([A-Za-z0-9_-]{10,})~', $url, $cocok) === 1) {
            return $cocok[1];
        }

        return null;
    }
}
