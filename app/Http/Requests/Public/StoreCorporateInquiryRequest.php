<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Requests\Public;

use App\Modules\Platform\Rules\TurnstileValid;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCorporateInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            TurnstileValid::FIELD => [new TurnstileValid($this->ip())],
            'company_name' => ['required', 'string', 'max:200'],
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_email' => ['required', 'email:rfc', 'max:180'],
            'contact_phone' => ['required', 'string', 'max:25'],
            'contact_position' => ['nullable', 'string', 'max:120'],
            'training_scheme_id' => ['nullable', Rule::exists('training_schemes', 'id')->where('is_published', true)],
            'participant_count' => ['nullable', 'integer', 'min:1', 'max:500'],
            'preferred_start_date' => ['nullable', 'date', 'after_or_equal:today'],
            'preferred_location' => ['nullable', 'string', 'max:180'],
            'delivery_mode' => ['nullable', 'in:offline,online,hybrid'],
            'message' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'company_name' => 'nama perusahaan',
            'contact_name' => 'nama penanggung jawab',
            'contact_email' => 'email',
            'contact_phone' => 'nomor telepon',
            'contact_position' => 'jabatan',
            'training_scheme_id' => 'skema pelatihan',
            'participant_count' => 'jumlah peserta',
            'preferred_start_date' => 'tanggal yang diinginkan',
            'preferred_location' => 'lokasi',
            'delivery_mode' => 'metode pelaksanaan',
            'message' => 'pesan',
        ];
    }
}
