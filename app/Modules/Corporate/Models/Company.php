<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Corporate\Models;

use App\Modules\Corporate\Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property bool $is_partner
 */
#[Fillable([
    'name', 'slug', 'legal_name', 'npwp', 'industry', 'address', 'city', 'phone',
    'email', 'website', 'pic_name', 'pic_position', 'pic_phone', 'pic_email',
    'logo_path', 'is_partner', 'notes',
])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_partner' => 'boolean'];
    }

    /**
     * @return HasMany<CorporateInquiry, $this>
     */
    public function inquiries(): HasMany
    {
        return $this->hasMany(CorporateInquiry::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function partners(Builder $query): void
    {
        $query->where('is_partner', true)->orderBy('name');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
