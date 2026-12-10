<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Database\Factories\PaymentFactory;
use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $invoice_number
 * @property PaymentProvider $provider
 * @property PaymentStatus $status
 * @property string $total_amount
 * @property Carbon|null $expires_at
 * @property Carbon|null $paid_at
 * @property Carbon|null $refunded_at
 * @property Carbon|null $reminder_sent_at
 * @property Carbon|null $created_at
 * @property int|null $external_invoice_id
 * @property string|null $external_invoice_url
 * @property string|null $external_invoice_pdf_url
 * @property string|null $gateway_reference
 * @property string|null $gateway_idempotency_key
 * @property string|null $payment_url
 * @property string|null $qris_payload
 * @property array<string, mixed>|null $raw_response
 * @property int|null $unique_code
 */
#[Fillable([
    'invoice_number', 'payable_type', 'payable_id', 'user_id', 'provider', 'method',
    'method_label', 'amount', 'fee_amount', 'total_amount', 'unique_code', 'status', 'merchant_order_id',
    'gateway_reference', 'gateway_idempotency_key', 'payment_url', 'va_number',
    'qris_payload', 'expires_at',
    'paid_at', 'refunded_at', 'verified_by', 'raw_response',
    'external_invoice_id', 'external_invoice_url', 'external_invoice_pdf_url',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => PaymentProvider::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'fee_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'refunded_at' => 'datetime',
            'raw_response' => 'array',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    /**
     * @return HasMany<PaymentProof, $this>
     */
    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class)->latest();
    }

    /**
     * @return HasMany<PaymentCallback, $this>
     */
    public function callbacks(): HasMany
    {
        return $this->hasMany(PaymentCallback::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', [
            PaymentStatus::Pending->value,
            PaymentStatus::AwaitingVerification->value,
        ]);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->isPast()
            && ! $this->status->isSettled();
    }

    /**
     * Nominal yang dilaporkan gateway harus sama persis dengan tagihan.
     *
     * Selisih sekecil apa pun ditolak: callback yang mengaku membayar lebih
     * sedikit dari tagihan adalah upaya penipuan yang paling sederhana.
     */
    public function amountMatches(float|string $reported): bool
    {
        $normalise = static fn (float|string $value): string => number_format(
            (float) $value,
            2,
            '.',
            '',
        );

        return $normalise($reported) === $normalise($this->total_amount);
    }

    public function getRouteKeyName(): string
    {
        return 'invoice_number';
    }
}
