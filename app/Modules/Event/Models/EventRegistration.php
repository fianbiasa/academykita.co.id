<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Models;

use App\Modules\Billing\Contracts\Invoiceable;
use App\Modules\Billing\Models\Payment;
use App\Modules\Event\Database\Factories\EventRegistrationFactory;
use App\Modules\Event\Enums\EventRegistrationStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu kursi pada sebuah event.
 *
 * Data pendaftar disimpan di baris ini, bukan dibaca dari akun
 * penggunanya: event terbuka untuk tamu tanpa akun, dan bagi yang punya
 * akun pun nama serta instansi yang dipakai saat mendaftar belum tentu
 * sama dengan yang tercatat di profilnya.
 *
 * @property int $id
 * @property int $event_id
 * @property int|null $user_id
 * @property string $ticket_code
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $company_name
 * @property string|null $job_title
 * @property EventRegistrationStatus $status
 * @property int|null $payment_id
 * @property Carbon|null $checked_in_at
 */
#[Fillable([
    'event_id', 'user_id', 'ticket_code', 'name', 'email', 'phone',
    'company_name', 'job_title', 'status', 'payment_id',
    'checked_in_at', 'checked_in_by',
])]
class EventRegistration extends Model implements Invoiceable
{
    /** @use HasFactory<EventRegistrationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EventRegistrationStatus::class,
            'checked_in_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    /**
     * Pendaftaran yang masih menempati kuota.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function occupyingSeat(Builder $query): void
    {
        $query->where('status', '!=', EventRegistrationStatus::Cancelled->value);
    }

    public function hasCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }

    /**
     * @return array{name: string, email?: ?string, phone?: ?string, company?: ?string, address?: ?string}
     */
    public function invoiceCustomer(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'company' => $this->company_name,
        ];
    }

    /**
     * @return list<array{name: string, qty: float|int, price: int, unit?: ?string, description?: ?string}>
     */
    public function invoiceLineItems(): array
    {
        $event = $this->event;

        return [[
            'name' => $event->type->label().': '.$event->title,
            'qty' => 1,
            'price' => (int) round((float) $event->price),
            'unit' => 'tiket',
            'description' => $event->starts_at->translatedFormat('d F Y, H:i').' WIB',
        ]];
    }

    public function invoiceNotes(): ?string
    {
        return 'Kode tiket: '.$this->ticket_code;
    }

    public function getRouteKeyName(): string
    {
        return 'ticket_code';
    }
}
