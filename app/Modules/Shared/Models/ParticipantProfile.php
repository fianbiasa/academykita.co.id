<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Models;

use App\Modules\Shared\Database\Factories\ParticipantProfileFactory;
use App\Modules\Shared\Enums\Gender;
use App\Modules\Shared\Enums\LastEducation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $nik
 * @property string|null $birth_place
 * @property Carbon|null $birth_date
 * @property Gender|null $gender
 * @property LastEducation|null $last_education
 */
#[Fillable([
    'user_id', 'nik', 'birth_place', 'birth_date', 'gender', 'address', 'city',
    'province', 'postal_code', 'last_education', 'company_name', 'job_title',
    'work_experience_years', 'emergency_contact_name', 'emergency_contact_phone',
])]
#[Hidden(['nik'])]
class ParticipantProfile extends Model
{
    /** @use HasFactory<ParticipantProfileFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // NIK adalah data pribadi menurut UU PDP 27/2022: dienkripsi saat disimpan.
            'nik' => 'encrypted',
            'birth_date' => 'date',
            'gender' => Gender::class,
            'last_education' => LastEducation::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
