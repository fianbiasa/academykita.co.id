<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Enums\SupportedLocale;
use Illuminate\Contracts\Translation\Translator;

/**
 * Menyiapkan kamus antarmuka yang dikirim ke peramban.
 *
 * Berkas `lang/{id,en}/ui.php` adalah satu-satunya sumber teks antarmuka.
 * React tidak memanggil `__()` per teks — seluruh grup `ui` dikirim sekali
 * sebagai once prop, lalu diingat klien selama ia berpindah halaman.
 */
class UiTranslations
{
    public function __construct(private Translator $translator) {}

    /**
     * Kamus untuk satu bahasa, sudah ditimpa di atas bahasa bawaan.
     *
     * Penggabungan ini yang membuat terjemahan boleh tertinggal sebagian:
     * kunci yang belum diterjemahkan ke bahasa Inggris jatuh ke kalimat
     * Indonesianya, bukan tampil sebagai `nav.schemes` di tengah halaman.
     * Tanpa itu, menambah satu teks baru berarti langsung merusak versi
     * Inggrisnya sampai seseorang ingat menerjemahkannya.
     *
     * `array_replace_recursive`, bukan `array_merge_recursive`: yang kedua
     * menggabungkan dua teks dengan kunci sama menjadi larik berisi
     * keduanya, bukan menimpanya.
     *
     * @return array<string, mixed>
     */
    public function forLocale(SupportedLocale $locale): array
    {
        $fallback = $this->group(SupportedLocale::default());

        if ($locale === SupportedLocale::default()) {
            return $fallback;
        }

        return array_replace_recursive($fallback, $this->group($locale));
    }

    /**
     * @return array<string, mixed>
     */
    private function group(SupportedLocale $locale): array
    {
        $lines = $this->translator->get('ui', [], $locale->value);

        /*
         * Translator mengembalikan kunci yang diminta apa adanya ketika
         * berkasnya tidak ada. Dikembalikan sebagai larik kosong supaya
         * kegagalan itu tidak menyamar sebagai kamus berisi teks "ui".
         */
        return is_array($lines) ? $lines : [];
    }
}
