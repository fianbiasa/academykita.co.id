<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Enums;

/**
 * Jenis artikel.
 *
 * Artikel video yang isinya hanya satu tautan tampil ganjil sebagai
 * artikel teks biasa — videonya tenggelam di tengah paragraf, atau
 * malah tidak tampil sama sekali karena pembersih HTML membuang
 * iframe-nya. Dengan jenis yang dinyatakan, halamannya dapat menaruh
 * pemutarnya lebih dulu dan teksnya menjadi keterangan.
 */
enum PostType: string
{
    case Text = 'text';
    case Video = 'video';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Artikel Teks',
            self::Video => 'Artikel Video',
        };
    }

    public function isVideo(): bool
    {
        return $this === self::Video;
    }
}
