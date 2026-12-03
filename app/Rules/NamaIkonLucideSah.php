<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Rules;

use App\Support\NamaIkonLucide;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nama ikon yang benar-benar ada di lucide-react.
 *
 * Beranda menggambar ikon bidang lewat DynamicIcon. Nama yang tidak
 * dikenali tidak menimbulkan error apa pun — ia hanya diam-diam
 * berganti menjadi ikon cadangan. Staf yang mengetik `helmet-safety`
 * (nama Font Awesome) melihat formulirnya tersimpan dengan sukses,
 * lalu bertanya-tanya mengapa berandanya tidak berubah.
 *
 * Karena itu ditolak di sini, bukan dibiarkan tersimpan.
 */
class NamaIkonLucideSah implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! NamaIkonLucide::sah($value)) {
            $fail('Nama ikon tidak dikenali Lucide. Salin nama ikonnya dari lucide.dev/icons, contoh hard-hat.');
        }
    }
}
