<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Models;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property string $name
 * @property string $slug
 * @property string $content
 * @property string|null $video_url
 */
#[Fillable([
    'user_id', 'training_scheme_id', 'name', 'slug', 'job_title', 'company_name',
    'photo_path', 'content', 'video_url', 'rating', 'is_published', 'sort_order',
])]
class Testimonial extends Model
{
    /** @use HasFactory<TestimonialFactory> */
    use HasFactory;

    /**
     * Slug lahir dari namanya, dan tidak pernah berubah lagi: alamat
     * testimoni yang sudah dibagikan tidak boleh mati hanya karena staf
     * memperbaiki ejaan nama alumninya.
     */
    protected static function booted(): void
    {
        static::creating(function (self $testimonial): void {
            if (blank($testimonial->slug)) {
                $testimonial->slug = self::slugUnik($testimonial->name);
            }
        });
    }

    /**
     * Diisi SEBELUM tersimpan, bukan sesudah: mengisinya sesudah berarti
     * ada satu saat ketika barisnya ada tanpa slug, dan pada saat itu
     * alamatnya menunjuk ke mana pun.
     *
     * Dua alumni bernama sama mendapat akhiran acak. Tanpa itu
     * penyimpanan yang kedua gagal pada indeks uniknya, dan staf hanya
     * melihat galat basis data yang tidak menjelaskan apa pun.
     */
    private static function slugUnik(string $nama): string
    {
        $dasar = Str::slug($nama) ?: 'testimoni';
        $slug = $dasar;

        while (self::query()->where('slug', $slug)->exists()) {
            $slug = $dasar.'-'.Str::lower(Str::random(6));
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /**
     * @return BelongsTo<TrainingScheme, $this>
     */
    public function scheme(): BelongsTo
    {
        return $this->belongsTo(TrainingScheme::class, 'training_scheme_id');
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order');
    }
}
