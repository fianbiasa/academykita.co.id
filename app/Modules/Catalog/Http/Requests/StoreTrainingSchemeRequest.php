<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\CertificationBody;
use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Platform\Concerns\SanitisesHtml;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreTrainingSchemeRequest extends FormRequest
{
    use SanitisesHtml;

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
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'max:250'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:120'],
            'duration_hours' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'delivery_modes' => ['nullable', 'array'],
            'delivery_modes.*' => [new Enum(DeliveryMode::class)],
            'certification_body' => ['required', new Enum(CertificationBody::class)],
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
            'certification_body' => 'lembaga sertifikasi',
            'base_price' => 'harga acuan',
            'thumbnail' => 'gambar sampul',
            'brochure' => 'brosur',
        ];
    }
}
