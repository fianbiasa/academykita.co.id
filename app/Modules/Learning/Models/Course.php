<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Models;

use App\Modules\Billing\Contracts\Invoiceable;
use App\Modules\Billing\Contracts\PaymentFollowUp;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Learning\Database\Factories\CourseFactory;
use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Enums\CourseLevel;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Kelas online. Wadah modul dan pelajaran.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property CourseLevel $level
 * @property CourseAccessType $access_type
 * @property bool $requires_sequential
 * @property bool $is_published
 */
#[Fillable([
    'training_scheme_id', 'title', 'slug', 'summary', 'description', 'thumbnail_path',
    'level', 'estimated_minutes', 'access_type', 'price', 'access_duration_days',
    'requires_sequential', 'is_published', 'created_by',
])]
class Course extends Model implements Invoiceable, PaymentFollowUp
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => CourseLevel::class,
            'access_type' => CourseAccessType::class,
            'price' => 'decimal:2',
            'requires_sequential' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /**
     * Pembuat kelas ini.
     *
     * Dipakai menyaring kelas milik mentor: kewenangannya atas kuis
     * ditelusuri lewat batch, dan penelusuran itu tidak akan pernah
     * menemukan kelas yang baru saja ia buat sendiri.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * @return BelongsTo<TrainingScheme, $this>
     */
    public function scheme(): BelongsTo
    {
        return $this->belongsTo(TrainingScheme::class, 'training_scheme_id');
    }

    /**
     * @return HasMany<CourseModule, $this>
     */
    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('sort_order');
    }

    /**
     * Seluruh pelajaran kelas ini, lintas modul, dalam urutan tampilnya.
     *
     * @return HasManyThrough<Lesson, CourseModule, $this>
     */
    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, CourseModule::class)
            ->orderBy('course_modules.sort_order')
            ->orderBy('lessons.sort_order');
    }

    /**
     * @return HasMany<CourseEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Identitas pembeli untuk invoice.
     *
     * Diambil dari pembayar, bukan dari kelasnya: satu baris kelas
     * dibeli banyak orang, dan kelas itu sendiri tidak mengenali
     * siapa pun.
     *
     * @return array{name: string, email?: ?string, phone?: ?string, company?: ?string, address?: ?string}
     */
    public function invoiceCustomer(User $payer): array
    {
        return [
            'name' => $payer->name,
            'email' => $payer->email,
            'phone' => $payer->phone,
        ];
    }

    /**
     * @return list<array{name: string, qty: float|int, price: int, unit?: ?string, description?: ?string}>
     */
    public function invoiceLineItems(): array
    {
        return [[
            'name' => 'Kelas Online — '.$this->title,
            'qty' => 1,
            'price' => (int) round((float) $this->price),
            'unit' => 'kelas',
            'description' => $this->summary,
        ]];
    }

    public function invoiceNotes(): ?string
    {
        return 'Akses kelas terbuka otomatis setelah pembayaran ini lunas.';
    }

    /**
     * @return array{instruction: string, url: string}
     */
    public function paidFollowUp(): array
    {
        return [
            'instruction' => 'Kelas Anda sudah terbuka dan dapat diikuti sekarang.',
            'url' => route('courses.show', $this),
        ];
    }
}
