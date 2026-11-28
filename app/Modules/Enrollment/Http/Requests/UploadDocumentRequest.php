<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Http\Requests;

use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Enrollment\Models\Enrollment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\File;

class UploadDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $enrollment = $this->route('enrollment');

        return $enrollment instanceof Enrollment
            && $this->user()?->can('uploadDocument', $enrollment);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', new Enum(DocumentType::class)],
            'label' => ['nullable', 'string', 'max:150', 'required_if:type,lainnya'],
            // Validasi memeriksa tipe MIME sebenarnya, bukan sekadar ekstensi:
            // berkas .php yang diganti namanya jadi .jpg tetap tertolak.
            'file' => [
                'required',
                File::types(['pdf', 'jpg', 'jpeg', 'png'])->max(5 * 1024),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'jenis berkas',
            'label' => 'nama berkas',
            'file' => 'berkas',
        ];
    }
}
