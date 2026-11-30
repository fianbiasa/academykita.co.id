<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Models;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Event\Database\Factories\EventFactory;
use App\Modules\Event\Enums\EventStatus;
use App\Modules\Event\Enums\EventType;
use App\Modules\Platform\Support\LocalTime;
use App\Modules\Shared\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Seminar, workshop, webinar, atau gathering.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property EventType $type
 * @property EventStatus $status
 * @property DeliveryMode $delivery_mode
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property Carbon|null $registration_closes_at
 * @property int|null $quota
 * @property string $price
 * @property array<int, array<string, string|null>>|null $speakers
 * @property string|null $cover_path
 * @property string|null $description
 * @property string|null $location_name
 * @property string|null $address
 * @property string|null $maps_url
 * @property string|null $online_url
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property Carbon|null $updated_at
 * @property int|null $seats_taken
 * @property int|null $attended_count
 */
#[Fillable([
    'title', 'slug', 'type', 'description', 'cover_path', 'delivery_mode',
    'location_name', 'address', 'maps_url', 'online_url', 'starts_at', 'ends_at',
    'registration_closes_at', 'quota', 'price', 'speakers', 'status',
    'meta_title', 'meta_description', 'created_by',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'status' => EventStatus::class,
            'delivery_mode' => DeliveryMode::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_closes_at' => 'datetime',
            'price' => 'decimal:2',
            'speakers' => 'array',
        ];
    }

    /**
     * @return HasMany<EventRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Event yang boleh dilihat publik.
     *
     * Draf disembunyikan; sisanya tampil — termasuk yang dibatalkan,
     * supaya orang yang memegang tautannya menemukan alasannya alih-alih
     * menghadapi 404.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        $query->whereIn('status', array_map(
            fn (EventStatus $status): string => $status->value,
            array_filter(EventStatus::cases(), fn (EventStatus $s): bool => $s->isPublic()),
        ));
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where('ends_at', '>=', now())->orderBy('starts_at');
    }

    /**
     * Arsip: acara yang sudah lewat, terbaru lebih dulu.
     *
     * Dipisah dari upcoming() berdasarkan `ends_at`, bukan `starts_at`:
     * acara dua hari yang sedang berjalan hari kedua belum selesai dan
     * tidak boleh pindah ke arsip.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function past(Builder $query): void
    {
        $query->where('ends_at', '<', now())->orderByDesc('starts_at');
    }

    /**
     * Jam dinding acara, ditandai zona waktu yang sebenarnya.
     *
     * Jam acara diketik staf lewat kolom `datetime-local` dan tersimpan
     * apa adanya; yang mereka maksud selalu WIB. Lihat LocalTime untuk
     * bedanya dengan cap waktu mesin seperti `checked_in_at`.
     */
    public function wallClock(string $attribute): CarbonImmutable
    {
        return LocalTime::wallClock($this->getAttribute($attribute));
    }

    /**
     * Label jam acara siap tampil, tanpa konversi zona waktu.
     */
    public function formatted(string $attribute, string $format = 'l, d F Y · H:i'): string
    {
        return (string) LocalTime::wallLabel($this->getAttribute($attribute), $format);
    }

    public function isFree(): bool
    {
        return (float) $this->price <= 0.0;
    }

    /**
     * Null berarti tanpa batas kursi — bukan nol kursi.
     */
    public function seatsLeft(): ?int
    {
        if ($this->quota === null) {
            return null;
        }

        return max(0, $this->quota - ($this->seats_taken ?? 0));
    }

    public function isFull(): bool
    {
        return $this->seatsLeft() === 0;
    }

    public function registrationHasClosed(): bool
    {
        return $this->registration_closes_at !== null
            && $this->registration_closes_at->isPast();
    }

    public function acceptsRegistration(): bool
    {
        if (! $this->status->acceptsRegistration()) {
            return false;
        }

        /*
         * Acara yang sudah berlalu ditolak walau statusnya belum sempat
         * diubah staf. Tanpa ini, event lama yang terlupakan tetap
         * menerima pendaftar.
         */
        if ($this->ends_at->isPast() || $this->registrationHasClosed()) {
            return false;
        }

        return ! $this->isFull();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
