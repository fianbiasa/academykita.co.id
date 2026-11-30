<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Concerns;

use App\Modules\Platform\Contracts\HtmlSanitizer;

/**
 * Membersihkan kolom HTML sebelum validasi berjalan.
 *
 * Dibersihkan di `prepareForValidation`, bukan sesudahnya. Dengan begitu
 * aturan panjang maksimum dihitung atas HTML yang BENAR-BENAR disimpan,
 * dan tidak ada jalan apa pun dari request ke basis data yang melewati
 * pembersih ini — termasuk `$request->validated()` yang dipakai di mana-mana.
 */
trait SanitisesHtml
{
    /**
     * Nama kolom yang isinya dirender sebagai HTML.
     *
     * @return list<string>
     */
    abstract protected function htmlFields(): array;

    protected function prepareForValidation(): void
    {
        $sanitizer = app(HtmlSanitizer::class);
        $bersih = [];

        foreach ($this->htmlFields() as $field) {
            if (! $this->has($field)) {
                continue;
            }

            $nilai = $this->input($field);

            $bersih[$field] = is_string($nilai) ? $sanitizer->clean($nilai) : $nilai;
        }

        if ($bersih !== []) {
            $this->merge($bersih);
        }
    }
}
