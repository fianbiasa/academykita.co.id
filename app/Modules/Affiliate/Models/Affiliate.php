<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Models;

use App\Modules\Affiliate\Database\Factories\AffiliateFactory;
use App\Modules\Affiliate\Enums\AffiliateStatus;
use App\Modules\Affiliate\Enums\CommissionStatus;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Akun afiliat: mitra yang merujuk peserta dan mendapat komisi.
 *
 * Bukan peran kelima, melainkan profil yang menempel pada sebuah akun.
 * `users.role` hanya menampung satu nilai, sehingga menjadikan afiliat
 * sebagai peran akan memaksa mentor atau peserta yang juga merujuk untuk
 * memilih salah satu — dan kehilangan akses ke yang lain.
 *
 * @property int $id
 * @property string $code
 * @property AffiliateStatus $status
 * @property string|null $commission_rate
 */
#[Fillable([
    'user_id', 'code', 'business_name', 'commission_rate', 'status',
    'npwp', 'bank_name', 'bank_account_number', 'bank_account_holder',
    'notes', 'approved_by',
])]
#[Hidden(['npwp', 'bank_account_number'])]
class Affiliate extends Model
{
    /** @use HasFactory<AffiliateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AffiliateStatus::class,
            'commission_rate' => 'decimal:2',
            /*
             * NPWP dan nomor rekening diperlakukan seperti NIK peserta:
             * tersimpan terenkripsi dan tidak pernah ikut terserialisasi
             * ke peramban. Keduanya hanya dibuka di halaman milik
             * afiliatnya sendiri dan di layar pencairan milik staf.
             */
            'npwp' => 'encrypted',
            'bank_account_number' => 'encrypted',
        ];
    }

    /**
     * Kode rujukan yang masuk ke URL.
     *
     * Huruf besar tanpa karakter yang mudah tertukar saat dibacakan lewat
     * telepon: tanpa 0/O dan 1/I/L. Afiliat B2B sering mendiktekan
     * kodenya, bukan menyalin tautannya.
     */
    public static function generateCode(): string
    {
        do {
            $acak = str_replace(
                ['0', 'O', '1', 'I', 'L'],
                ['2', '2', '3', '3', '4'],
                Str::upper(Str::password(6, symbols: false, numbers: true, letters: true)),
            );

            $code = 'KITA'.$acak;
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * @return HasMany<AffiliateClick, $this>
     */
    public function clicks(): HasMany
    {
        return $this->hasMany(AffiliateClick::class);
    }

    /**
     * @return HasMany<AffiliateReferral, $this>
     */
    public function referrals(): HasMany
    {
        return $this->hasMany(AffiliateReferral::class);
    }

    /**
     * @return HasMany<AffiliateCommission, $this>
     */
    public function commissions(): HasMany
    {
        return $this->hasMany(AffiliateCommission::class);
    }

    /**
     * @return HasMany<AffiliatePayout, $this>
     */
    public function payouts(): HasMany
    {
        return $this->hasMany(AffiliatePayout::class);
    }

    /**
     * Saldo yang benar-benar dapat diajukan pencairannya: komisi yang
     * sudah matang dan belum terikat pengajuan mana pun.
     */
    public function withdrawableBalance(): string
    {
        return (string) $this->commissions()
            ->where('status', CommissionStatus::Matured)
            ->whereNull('affiliate_payout_id')
            ->sum('amount');
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', AffiliateStatus::Active->value);
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }
}
