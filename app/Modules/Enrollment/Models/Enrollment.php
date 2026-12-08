<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Models;

use App\Modules\Billing\Contracts\Invoiceable;
use App\Modules\Billing\Contracts\PaymentFollowUp;
use App\Modules\Corporate\Models\Company;
use App\Modules\Enrollment\Database\Factories\EnrollmentFactory;
use App\Modules\Enrollment\Enums\DocumentType;
use App\Modules\Enrollment\Enums\EnrollmentSource;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\ReviewStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property int $id
 * @property string $registration_number
 * @property EnrollmentStatus $status
 * @property EnrollmentSource $source
 * @property string $total_amount
 * @property Carbon|null $verified_at
 */
#[Fillable([
    'registration_number', 'batch_id', 'user_id', 'company_id', 'source', 'status',
    'price', 'discount_amount', 'total_amount', 'discount_note', 'notes',
    'verified_by', 'verified_at', 'cancelled_at', 'cancellation_reason', 'completed_at',
])]
class Enrollment extends Model implements Invoiceable, PaymentFollowUp
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'source' => EnrollmentSource::class,
            'price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'verified_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
            'batch_reminder_sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    /**
     * @return HasMany<EnrollmentDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(EnrollmentDocument::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function occupyingSeat(Builder $query): void
    {
        $query->whereIn('status', EnrollmentStatus::occupyingSeat());
    }

    /**
     * Memindahkan status, menolak transisi yang tidak sah.
     *
     * Tanpa penjagaan ini, bug di satu alur bisa diam-diam membawa
     * pendaftaran ke status yang mustahil — misalnya "selesai" tanpa
     * pernah dibayar.
     */
    public function transitionTo(EnrollmentStatus $target): void
    {
        if (! $this->status->canTransitionTo($target)) {
            throw new LogicException(sprintf(
                'Transisi status pendaftaran %s dari "%s" ke "%s" tidak diizinkan.',
                $this->registration_number,
                $this->status->value,
                $target->value,
            ));
        }

        $this->status = $target;
        $this->save();
    }

    /**
     * Jenis berkas wajib yang belum diunggah atau masih ditolak.
     *
     * @return list<DocumentType>
     */
    public function missingRequiredDocuments(): array
    {
        $accepted = $this->documents
            ->reject(fn (EnrollmentDocument $doc): bool => $doc->status === ReviewStatus::Rejected)
            ->map(fn (EnrollmentDocument $doc): DocumentType => $doc->type)
            ->all();

        return array_values(array_filter(
            DocumentType::required(),
            fn (DocumentType $type): bool => ! in_array($type, $accepted, true),
        ));
    }

    public function hasCompleteDocuments(): bool
    {
        return $this->missingRequiredDocuments() === [];
    }

    public function allDocumentsApproved(): bool
    {
        return $this->hasCompleteDocuments()
            && $this->documents
                ->whereIn('type', DocumentType::required())
                ->every(fn (EnrollmentDocument $doc): bool => $doc->status === ReviewStatus::Approved);
    }

    public function getRouteKeyName(): string
    {
        return 'registration_number';
    }

    /**
     * @return array{name: string, email?: ?string, phone?: ?string, company?: ?string, address?: ?string}
     */
    public function invoiceCustomer(User $payer): array
    {
        /*
         * Identitas peserta diambil dari pendaftarannya sendiri, bukan
         * dari pembayar: tagihan korporat dibayar perusahaan, sedangkan
         * invoice tetap atas nama peserta yang dilatih.
         */
        $participant = $this->participant;

        return [
            'name' => $participant->name,
            'email' => $participant->email,
            'phone' => $participant->phone,
            'company' => $this->company?->name,
        ];
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Skema pelatihan yang diikuti, lewat batch-nya.
     *
     * Disediakan di sini agar modul lain — Learning, misalnya — tidak perlu
     * menelusuri `$enrollment->batch` sendiri. Penelusuran itu membuat
     * mereka bergantung pada bentuk data Scheduling tanpa terlihat sebagai
     * impor, sehingga lolos dari penjagaan batas modul.
     */
    public function trainingSchemeId(): ?int
    {
        return $this->batch?->training_scheme_id;
    }

    /**
     * Satu baris saja: peserta membeli satu kursi pada satu batch.
     *
     * Potongan harga tidak dibuat sebagai baris negatif — harga satuan
     * langsung memakai total_amount, sehingga jumlah pada invoice selalu
     * sama persis dengan tagihan yang kita terbitkan sendiri.
     *
     * @return list<array{name: string, qty: float|int, price: int, unit?: ?string, description?: ?string}>
     */
    public function invoiceLineItems(): array
    {
        $batch = $this->batch;

        return [[
            'name' => $batch->scheme->name,
            'qty' => 1,
            'price' => (int) round((float) $this->total_amount),
            'unit' => 'peserta',
            'description' => sprintf(
                'Batch %s · %s s.d. %s',
                $batch->code,
                $batch->start_date->translatedFormat('j F Y'),
                $batch->end_date->translatedFormat('j F Y'),
            ),
        ]];
    }

    public function invoiceNotes(): ?string
    {
        return "Nomor pendaftaran: {$this->registration_number}";
    }

    /**
     * @return array{instruction: string, url: string, extra: ?string}
     */
    public function paidFollowUp(): array
    {
        return [
            'instruction' => 'Langkah berikutnya: lengkapi berkas persyaratan di dashboard '
                .'peserta agar pendaftaran Anda dapat diverifikasi.',
            'url' => route('peserta.enrollments.show', $this),
            /*
             * Undangan grup angkatan dititipkan pada kabar lunas, sebab
             * inilah satu-satunya pesan yang pasti dibaca peserta tepat
             * setelah membayar. Sebelumnya tautannya dikirim staf satu
             * per satu lewat percakapan pribadi, dan yang terlewat tidak
             * pernah tahu grupnya ada.
             */
            'extra' => $this->undanganGrupWhatsApp(),
        ];
    }

    /**
     * Bolehkah pendaftaran ini diberi tautan grup angkatannya?
     *
     * Hanya yang uangnya sudah masuk dan kursinya masih dipegang. Grup
     * angkatan memuat tautan meeting, bahan ajar, dan pengumuman
     * panitia — bukan tempat bagi pendaftar yang belum membayar,
     * apalagi yang pendaftarannya sudah dibatalkan atau direfund.
     *
     * Tidak dipakai menyaring kabar lunas: pada saat kabar itu disusun,
     * status pendaftarannya belum tentu sudah berpindah ke "Sudah
     * Dibayar", dan menyaringnya di sana akan menelan undangan justru
     * pada pesan yang paling dibaca peserta.
     */
    public function berhakTautanGrupWhatsApp(): bool
    {
        return ! $this->status->isUnpaid() && $this->status->occupiesSeat();
    }

    /**
     * Ajakan bergabung ke grup WhatsApp angkatan, bila grupnya sudah ada.
     */
    private function undanganGrupWhatsApp(): ?string
    {
        $tautan = $this->batch->whatsapp_group_url;

        if ($tautan === null || $tautan === '') {
            return null;
        }

        return "Gabung grup WhatsApp batch {$this->batch->code} untuk informasi "
            ."pelaksanaan dan pengumuman dari panitia:\n".$tautan;
    }
}
