<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Concerns;

use App\Modules\Shared\Models\User;
use App\Rules\NomorWhatsAppSah;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
        ];
    }

    /**
     * Data yang dibutuhkan untuk menghubungi dan menerbitkan sertifikat.
     *
     * Dulu ketiganya baru ditanyakan entah kapan, dan akibatnya terlihat
     * di layar staf: pendaftar tanpa nomor yang bisa dihubungi, dan
     * alamat kosong pada berkas yang harus dikirim.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    protected function kontakRules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:25', new NomorWhatsAppSah],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:250'],
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }
}
