<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Rules;

use App\Support\TautanVideo;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Tautan video yang benar-benar dapat disemat.
 *
 * Bukan sekadar "berbentuk URL". Tautan Vimeo, berkas .mp4 langsung,
 * atau tautan Drive yang belum dibagikan semuanya lolos pemeriksaan
 * `url` biasa, lalu meninggalkan kotak hitam di tengah halaman publik
 * — dan staf baru mengetahuinya dari keluhan pengunjung.
 */
class TautanVideoDikenali implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! TautanVideo::dikenali($value)) {
            $fail('Tautan video harus dari YouTube atau Google Drive. Tempel tautan dari bilah alamat peramban.');
        }
    }
}
