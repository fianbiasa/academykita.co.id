<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Mitra LSP, LPK, korporat, dan instansi.
 *
 * @property string $name
 * @property string $type
 * @property Carbon|null $mou_signed_at
 * @property Carbon|null $mou_expires_at
 */
#[Fillable([
    'name', 'type', 'logo_path', 'website', 'description', 'mou_number',
    'mou_signed_at', 'mou_expires_at', 'mou_scope', 'is_published', 'sort_order',
])]
class Partner extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mou_signed_at' => 'date',
            'mou_expires_at' => 'date',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order');
    }

    public function mouIsExpired(): bool
    {
        return $this->mou_expires_at !== null && $this->mou_expires_at->isPast();
    }
}
