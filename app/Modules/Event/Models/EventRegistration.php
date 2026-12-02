<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Models;

use App\Modules\Billing\Contracts\Invoiceable;
use App\Modules\Billing\Contracts\PaymentFollowUp;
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
class EventRegistration extends Model implements Invoiceable, PaymentFollowUp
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
        return $this->belongsTo(User::class)->withTrashed();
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
        return $this->belongsTo(User::class, 'checked_in_by')->withTrashed();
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
     * Sudah lunas — atau memang tidak perlu dibayar.
     *
     * Status Confirmed hanya diberikan ConfirmRegistrationOnPayment,
     * sehingga inilah satu-satunya penanda bahwa uangnya sudah masuk.
     */
    public function isPaid(): bool
    {
        if ($this->event->isFree()) {
            return true;
        }

        return in_array($this->status, [
            EventRegistrationStatus::Confirmed,
            EventRegistrationStatus::Attended,
        ], true);
    }

    /**
     * Tiket yang benar-benar berlaku untuk masuk.
     *
     * Tidak cukup memeriksa status pendaftaran saja. Tiket acara berbayar
     * adalah barang yang dijual: sebelum lunas ia belum berhak apa-apa,
     * dan kode tiketnya sudah tercetak di invoice sehingga pemegangnya
     * bisa membukanya kapan saja. Acara yang dibatalkan juga melumpuhkan
     * seluruh tiketnya sekaligus — pembatalan adalah jalur resmi KITA
     * menghentikan acara, karena menghapusnya sengaja dilarang.
     */
    public function hasValidTicket(): bool
    {
        return $this->status->hasTicket()
            && $this->isPaid()
            && $this->event->status->acceptsTicket();
    }

    /**
     * Alasan tiket tidak berlaku, untuk ditunjukkan pemegangnya.
     */
    public function invalidTicketReason(): ?string
    {
        if (! $this->status->hasTicket()) {
            return 'Pendaftaran ini sudah dibatalkan, tiketnya tidak berlaku.';
        }

        if (! $this->event->status->acceptsTicket()) {
            return "Acara ini {$this->event->status->label()}. Tiket tidak berlaku untuk masuk.";
        }

        if (! $this->isPaid()) {
            return 'Pembayaran tiket belum kami terima. E-tiket berlaku setelah pembayaran dikonfirmasi.';
        }

        return null;
    }

    /**
     * @return array{name: string, email?: ?string, phone?: ?string, company?: ?string, address?: ?string}
     */
    public function invoiceCustomer(User $payer): array
    {
        /*
         * Identitas pendaftar acara diisi di formulirnya sendiri dan
         * boleh berbeda dari akun yang membayar.
         */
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

    /**
     * @return array{instruction: string, url: string}
     */
    public function paidFollowUp(): array
    {
        return [
            'instruction' => 'E-tiket beserta kode QR Anda sudah terbit. Tunjukkan kode itu '
                .'di meja registrasi pada hari pelaksanaan.',
            'url' => route('events.ticket', $this->ticket_code),
        ];
    }
}
