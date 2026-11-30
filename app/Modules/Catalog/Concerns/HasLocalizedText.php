<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Concerns;

use App\Modules\Platform\Enums\SupportedLocale;

/**
 * Isi katalog yang punya padanan bahasa Inggris di kolom `*_en`.
 *
 * Hanya nama dan ringkasan yang dwibahasa. Uraian panjang, prasyarat, dan
 * capaian pembelajaran tetap berbahasa Indonesia: isinya mengacu pada
 * regulasi Kemnaker dan skema BNSP yang memang hanya terbit dalam bahasa
 * Indonesia, dan menerjemahkannya setengah-setengah lebih menyesatkan
 * daripada membiarkannya utuh.
 */
trait HasLocalizedText
{
    /**
     * Nama dalam bahasa yang sedang aktif.
     *
     * Kolom `*_en` boleh kosong — sebagian skema memang tidak punya nama
     * Inggris yang baku — dan yang kosong jatuh ke nama Indonesianya.
     */
    public function localizedName(): string
    {
        return $this->localized('name');
    }

    /**
     * Nama dalam bahasa yang satunya, untuk ditulis sebagai anak judul.
     *
     * Saat situs berbahasa Inggris, inilah nama resmi yang tercetak di
     * sertifikat; pembacanya tetap perlu melihatnya. Kembalinya null bila
     * tidak ada padanan, atau bila keduanya kebetulan sama.
     */
    public function alternateName(): ?string
    {
        return $this->alternate('name');
    }

    public function localizedSummary(): ?string
    {
        $summary = $this->localized('summary');

        return $summary === '' ? null : $summary;
    }

    private function localized(string $column): string
    {
        $native = (string) ($this->{$column} ?? '');

        if (! $this->wantsEnglish()) {
            return $native;
        }

        $english = (string) ($this->{$column.'_en'} ?? '');

        return $english !== '' ? $english : $native;
    }

    private function alternate(string $column): ?string
    {
        $native = (string) ($this->{$column} ?? '');
        $english = (string) ($this->{$column.'_en'} ?? '');

        $other = $this->wantsEnglish() ? $native : $english;

        return $other !== '' && $other !== $this->localized($column) ? $other : null;
    }

    private function wantsEnglish(): bool
    {
        return app()->getLocale() === SupportedLocale::English->value;
    }
}
