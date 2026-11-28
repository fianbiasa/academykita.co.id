<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * @property string $group
 * @property string $key
 * @property string|null $value
 * @property string $type
 * @property bool $is_secret
 * @property string|null $label
 */
#[Fillable(['group', 'key', 'value', 'type', 'is_secret', 'label'])]
// Nilai mentah tidak pernah ikut terserialisasi: untuk pengaturan rahasia
// itu berarti kunci API terkirim ke klien.
#[Hidden(['value'])]
class Setting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_secret' => 'boolean'];
    }

    /**
     * Nilai mentah dikonversi ke tipe PHP sesuai kolom `type`.
     *
     * Pengaturan rahasia didekripsi di sini. Nilai yang gagal didekripsi —
     * misalnya setelah APP_KEY berganti — dikembalikan sebagai null, bukan
     * melempar pengecualian yang akan merusak seluruh halaman.
     */
    public function castedValue(): mixed
    {
        if ($this->value === null) {
            return null;
        }

        if ($this->is_secret) {
            try {
                return Crypt::decryptString($this->value);
            } catch (DecryptException) {
                return null;
            }
        }

        return match ($this->type) {
            'number' => is_numeric($this->value) ? $this->value + 0 : null,
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($this->value, true),
            default => $this->value,
        };
    }

    /**
     * Apakah rahasia ini sudah terisi, tanpa membocorkan nilainya.
     */
    public function hasValue(): bool
    {
        return $this->value !== null && $this->value !== '';
    }
}
