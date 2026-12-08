<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Models;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Corporate\Models\Company;
use App\Modules\Scheduling\Database\Factories\BatchFactory;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Penyelenggaraan konkret dari sebuah skema. Objek yang didaftari peserta.
 *
 * @property int $id
 * @property string $code
 * @property BatchStatus $status
 * @property DeliveryMode $delivery_mode
 * @property string|null $whatsapp_group_url
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property Carbon|null $registration_opens_at
 * @property Carbon|null $registration_closes_at
 * @property Carbon|null $early_bird_until
 * @property int $quota
 * @property string $price
 * @property string|null $early_bird_price
 * @property int|null $seats_taken
 */
#[Fillable([
    'training_scheme_id', 'company_id', 'code', 'title', 'delivery_mode', 'location_name',
    'address', 'maps_url', 'online_meeting_url', 'whatsapp_group_url', 'start_date', 'end_date',
    'registration_opens_at', 'registration_closes_at', 'quota', 'min_participants',
    'price', 'early_bird_price', 'early_bird_until', 'status', 'notes', 'created_by',
])]
class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'registration_opens_at' => 'datetime',
            'registration_closes_at' => 'datetime',
            'early_bird_until' => 'date',
            'status' => BatchStatus::class,
            'delivery_mode' => DeliveryMode::class,
            'price' => 'decimal:2',
            'early_bird_price' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<TrainingScheme, $this>
     */
    public function scheme(): BelongsTo
    {
        return $this->belongsTo(TrainingScheme::class, 'training_scheme_id');
    }

    /**
     * @return HasMany<BatchSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(BatchSession::class)->orderBy('session_date')->orderBy('start_time');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function mentors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'batch_mentors')
            ->withPivot(['role', 'fee'])
            ->withTimestamps();
    }

    /**
     * Perusahaan pemilik batch privat.
     *
     * Terisi berarti batch in-house: `publiclyVisible()` menyaringnya
     * keluar dari jadwal maupun katalog, dan harganya tidak pernah
     * menjadi "mulai dari" di etalase karena hasil negosiasi.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /**
     * Batch yang boleh dilihat publik: statusnya terbuka/berjalan dan bukan
     * batch privat milik perusahaan tertentu.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        $query->whereIn('status', [
            BatchStatus::Open->value,
            BatchStatus::Closed->value,
            BatchStatus::Running->value,
        ])->whereNull('company_id');
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where('start_date', '>=', today())->orderBy('start_date');
    }

    /**
     * Sisa kursi.
     *
     * `seats_taken` BUKAN kolom tabel ini; jumlah kursi terpakai ada di
     * tabel milik modul Enrollment, yang tidak boleh diimpor Scheduling —
     * Enrollment sudah bergantung ke arah sini, dan relasi sebaliknya
     * membuat grafik modulnya melingkar. Angkanya karena itu diisi dari
     * composition root lewat App\Concerns\CountsBatchSeats.
     *
     * Melempar bila belum diisi, alih-alih menganggapnya nol. Pernah
     * dianggap nol, dan akibatnya tidak terlihat oleh siapa pun: setiap
     * batch tampak kosong di seluruh halaman publik, tombolnya berbunyi
     * "Daftar" untuk batch yang sudah penuh, dan calon peserta baru
     * ditolak di langkah terakhir. Lebih baik berisik di pengembangan
     * daripada salah diam-diam di hadapan pengunjung.
     */
    public function seatsLeft(): int
    {
        if ($this->seats_taken === null) {
            throw new RuntimeException(
                "Jumlah kursi terpakai batch {$this->code} belum dimuat. "
                .'Pakai App\Concerns\CountsBatchSeats pada kueri yang membacanya.',
            );
        }

        return max(0, $this->quota - $this->seats_taken);
    }

    public function isFull(): bool
    {
        return $this->seatsLeft() === 0;
    }

    /**
     * Harga yang berlaku hari ini, memperhitungkan early bird.
     */
    public function effectivePrice(): string
    {
        $hasEarlyBird = $this->early_bird_price !== null
            && $this->early_bird_until !== null
            && today()->lessThanOrEqualTo($this->early_bird_until);

        return $hasEarlyBird ? $this->early_bird_price : $this->price;
    }

    public function acceptsRegistration(): bool
    {
        if (! $this->status->acceptsRegistration() || $this->isFull()) {
            return false;
        }

        /*
         * Tanggal buka dihormati bila terisi. Kolomnya sudah lama ada di
         * skema tetapi tidak pernah dibaca satu baris kode pun — jebakan
         * diam bagi siapa pun yang mengisinya lewat seeder atau impor lalu
         * heran kenapa pendaftaran tetap terbuka sejak awal.
         */
        if ($this->registration_opens_at !== null && $this->registration_opens_at->isFuture()) {
            return false;
        }

        /*
         * endOfDay(): kolomnya datetime, tetapi formulir admin memakai
         * input bertipe tanggal sehingga nilainya selalu tersimpan pukul
         * 00:00. Tanpa ini, batch yang diiklankan "pendaftaran ditutup 20
         * Desember" sudah menolak pendaftar sejak tengah malam tanggal 20
         * — sepanjang hari yang justru dijanjikan masih terbuka.
         */
        return $this->registration_closes_at === null
            || $this->registration_closes_at->endOfDay()->isFuture();
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }
}
