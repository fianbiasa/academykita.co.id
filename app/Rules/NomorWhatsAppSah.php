<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Rules;

use App\Support\NomorWhatsApp;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nomor yang benar-benar dapat dikirimi WhatsApp.
 *
 * Bukan sekadar "berisi angka". Pengingat pelatihan dan kode masuk
 * dikirim ke nomor ini; satu telepon rumah yang lolos di formulir
 * berarti satu peserta yang tidak pernah menerima apa pun, dan tidak
 * ada yang mengetahuinya sampai ia tidak hadir.
 */
class NomorWhatsAppSah implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || NomorWhatsApp::baku($value) === null) {
            $fail('Isi nomor WhatsApp yang aktif, contoh 081234567890.');
        }
    }
}
