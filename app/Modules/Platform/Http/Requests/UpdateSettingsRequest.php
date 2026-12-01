<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Http\Requests;

use App\Modules\Platform\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isOwner();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'settings' => ['required', 'array'],
            // Hanya kunci yang sudah terdaftar yang boleh diubah; mencegah
            // penulisan pengaturan sembarangan lewat form.
            'settings.*' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /*
             * Pengaturan rahasia sengaja TIDAK termasuk yang dikenal di
             * sini. Halaman ini tidak pernah menampilkannya, sehingga
             * apa pun yang dikirim untuk kunci rahasia pasti bukan nilai
             * yang sah — paling mungkin blob terenkripsinya sendiri,
             * yang bila disimpan akan terenkripsi dua kali dan merusak
             * integrasinya tanpa satu pun gejala sampai email berhenti
             * terkirim.
             */
            $known = Setting::where('is_secret', false)->pluck('key')->all();

            foreach (array_keys((array) $this->input('settings', [])) as $key) {
                if (! in_array($key, $known, true)) {
                    $validator->errors()->add("settings.{$key}", "Pengaturan {$key} tidak dapat diubah dari halaman ini.");
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['settings' => 'pengaturan'];
    }
}
