<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Platform\Concerns\SanitisesHtml;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreTrainingSchemeRequest extends FormRequest
{
    /*
     * Kait pembersih HTML milik trait diberi nama lain karena kelas ini
     * punya prepareForValidation sendiri. Tanpa alias ini, metode kelas
     * membayangi metode trait tanpa galat apa pun — dan deskripsi skema
     * masuk ke basis data tanpa pernah dibersihkan.
     */
    use SanitisesHtml {
        prepareForValidation as private bersihkanKolomHtml;
    }

    /**
     * @return list<string>
     */
    protected function htmlFields(): array
    {
        return ['description'];
    }

    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole(
            UserRole::Owner,
            UserRole::Staff,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $scheme = $this->route('scheme');
        $schemeId = $scheme instanceof TrainingScheme ? $scheme->id : null;

        return [
            'training_field_id' => ['required', Rule::exists('training_fields', 'id')],
            'code' => ['required', 'string', 'max:30', Rule::unique('training_schemes', 'code')->ignore($schemeId)],
            'name' => ['required', 'string', 'max:180'],
            'name_en' => ['nullable', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:200', Rule::unique('training_schemes', 'slug')->ignore($schemeId)],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string'],
            'target_audience' => ['nullable', 'string'],
            'requirements' => ['nullable', 'array'],
            'requirements.*' => ['string', 'max:250'],
            'learning_outcomes' => ['nullable', 'array'],
            'learning_outcomes.*' => ['string', 'max:250'],
            'learning_outcomes_en' => ['nullable', 'array'],
            'learning_outcomes_en.*' => ['string', 'max:250'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'max:250'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:120'],
            'duration_hours' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'delivery_modes' => ['nullable', 'array'],
            'delivery_modes.*' => [new Enum(DeliveryMode::class)],
            'certification_body_id' => ['required', 'integer', 'exists:certification_bodies,id'],
            'certificate_validity_months' => ['nullable', 'integer', 'min:1', 'max:600'],
            'base_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'is_featured' => ['boolean'],
            'is_published' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'brochure' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'training_field_id' => 'bidang pelatihan',
            'code' => 'kode skema',
            'name' => 'nama skema',
            'slug' => 'slug',
            'certification_body_id' => 'lembaga sertifikasi',
            'base_price' => 'harga acuan',
            'thumbnail' => 'gambar sampul',
            'brochure' => 'brosur',
        ];
    }

    /**
     * Membuang baris kurikulum yang kosong — BERPASANGAN.
     *
     * Kedua daftarnya dipasangkan menurut urutan saat dicetak di
     * lampiran sertifikat. Membuang baris kosong di masing-masing daftar
     * secara terpisah menggeser pasangannya: unit ketiga mendapat
     * terjemahan unit keempat, dan sertifikat resmi keluar dengan
     * terjemahan yang salah tanpa ada yang menyadarinya.
     *
     * Baris yang sisi Indonesianya kosong dibuang seluruhnya. Unit tanpa
     * nama bukan unit, betapa pun lengkap terjemahannya.
     */
    protected function prepareForValidation(): void
    {
        $this->bersihkanKolomHtml();
        $this->bersihkanPersyaratan();

        $id = $this->input('learning_outcomes');
        $en = $this->input('learning_outcomes_en');

        if (! is_array($id)) {
            return;
        }

        $en = is_array($en) ? array_values($en) : [];
        $bersihId = [];
        $bersihEn = [];

        foreach (array_values($id) as $i => $baris) {
            /*
             * Baris kosong tiba sebagai null, bukan string kosong:
             * middleware TrimStrings memangkas spasinya lebih dulu, lalu
             * ConvertEmptyStringsToNull mengubah sisanya. Memeriksa
             * trim() di sini hanya menyiratkan pagar yang tidak pernah
             * tercapai.
             */
            if (! is_string($baris)) {
                continue;
            }

            $pasangan = $en[$i] ?? null;

            $bersihId[] = trim($baris);
            $bersihEn[] = is_string($pasangan) ? trim($pasangan) : '';
        }

        $this->merge([
            'learning_outcomes' => $bersihId,
            'learning_outcomes_en' => $bersihEn,
        ]);
    }

    /**
     * Membuang baris persyaratan yang kosong.
     *
     * Tidak berpasangan seperti kurikulum — persyaratan hanya satu
     * bahasa — sehingga cukup menyaring barisnya sendiri.
     */
    private function bersihkanPersyaratan(): void
    {
        $syarat = $this->input('requirements');

        if (! is_array($syarat)) {
            return;
        }

        $this->merge([
            'requirements' => array_values(array_filter(
                array_map(
                    fn (mixed $baris): string => is_string($baris) ? trim($baris) : '',
                    $syarat,
                ),
                fn (string $baris): bool => $baris !== '',
            )),
        ]);
    }
}
