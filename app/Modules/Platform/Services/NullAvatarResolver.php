<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\AvatarResolver;

/**
 * Tidak pernah mencari apa pun ke luar.
 *
 * Dipakai ketika GRAVATAR_ENABLED dimatikan — dan itulah keadaan di
 * lingkungan pengujian. Tanpa ini, setiap tes yang menyerialkan pengguna
 * yang sedang masuk akan menembak gravatar.com sungguhan: suite melambat
 * dari 14 detik menjadi 83, dan hasilnya bergantung pada sambungan
 * internet mesin yang menjalankannya.
 */
class NullAvatarResolver implements AvatarResolver
{
    public function urlFor(string $email, int $size = 160): ?string
    {
        return null;
    }
}
