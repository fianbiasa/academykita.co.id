<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Models;

use App\Modules\Shared\Database\Factories\UserFactory;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property UserRole $role
 * @property string|null $phone
 * @property string|null $job_title
 * @property string|null $avatar_path
 * @property bool $is_active
 * @property Carbon|null $last_login_at
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'role', 'phone', 'job_title', 'avatar_path', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, SoftDeletes, TwoFactorAuthenticatable;

    /**
     * Atribut turunan yang ikut setiap kali model ini diserialkan.
     *
     * `avatar` dibutuhkan di hampir setiap halaman area kerja — bilah
     * samping, bilah atas, menu pengguna — dan prop `auth.user` memang
     * sudah dikirim ke semuanya.
     *
     * @var list<string>
     */
    protected $appends = ['avatar'];

    /**
     * Alamat gambar profil.
     *
     * Berkas yang diunggah menang bila ada; selebihnya Gravatar.
     *
     * @return Attribute<string, never>
     */
    protected function avatar(): Attribute
    {
        return Attribute::get(fn (): string => $this->avatar_path === null
            ? $this->gravatarUrl()
            : '/storage/'.$this->avatar_path);
    }

    /**
     * Gravatar berdasarkan alamat email.
     *
     * SHA-256, bukan MD5. Keduanya masih dilayani Gravatar — sudah
     * diperiksa langsung ke layanannya — tetapi MD5 adalah fungsi hash
     * yang sudah patah dan rutin ditandai pemindai keamanan; tidak ada
     * alasan memakainya untuk hash baru.
     *
     * `d=404` disengaja. Gravatar membalas 404 bila alamatnya belum
     * terdaftar, komponen Avatar menangkap kegagalan itu, lalu
     * menampilkan inisial bermerek kita. Pilihan lain seperti `d=mp`
     * akan mengembalikan siluet abu-abu generik dan inisial itu tidak
     * akan pernah terlihat.
     *
     * Catatan privasi: hash alamat email ini tertanam di HTML dan
     * diminta peramban pengguna langsung ke gravatar.com. Hash alamat
     * email bukan anonim — alamat yang umum mudah dicocokkan kembali.
     */
    public function gravatarUrl(int $size = 160): string
    {
        $hash = hash('sha256', Str::lower(trim($this->email)));

        return sprintf('https://www.gravatar.com/avatar/%s?s=%d&d=404', $hash, $size);
    }

    /**
     * Membebaskan alamat email saat akun dihapus.
     *
     * Baris yang di-soft delete tetap menempati indeks unik `users.email`.
     * Akibatnya seseorang yang menghapus akunnya tidak pernah bisa
     * mendaftar lagi dengan alamat yang sama — pendaftarannya ditolak oleh
     * baris yang bahkan tidak terlihat lagi olehnya.
     *
     * Dipasang sebagai peristiwa model, bukan di dalam controller yang
     * menghapus. Hari ini hanya ada satu jalan penghapusan; begitu
     * penghapusan dari panel admin ditambahkan, jalan itu akan ikut
     * terlindungi tanpa ada yang perlu mengingatnya.
     */
    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            /*
             * Penghapusan permanen tidak perlu dianonimkan: barisnya
             * memang hilang beserta indeksnya.
             */
            if ($user->isForceDeleting()) {
                return;
            }

            $user->forceFill([
                'email' => $user->anonymisedEmail(),
                /*
                 * Ikut dikosongkan supaya barisnya tidak mengaku telah
                 * memverifikasi alamat yang tidak pernah ada.
                 */
                'email_verified_at' => null,
            ])->saveQuietly();
        });
    }

    /**
     * Alamat pengganti yang unik dan pasti tidak dapat dikirimi email.
     *
     * Domain `.invalid` dicadangkan RFC 2606 dan tidak akan pernah
     * teresolusi, sehingga tidak ada kemungkinan surat nyasar ke alamat
     * milik orang lain. Kuncinya memuat id baris agar unik, dan sebuah
     * nilai acak agar dua penghapusan atas baris yang sama — mungkin
     * terjadi bila suatu saat ada pemulihan — tetap tidak bertabrakan.
     *
     * Alamat aslinya TIDAK disimpan di mana pun. Anonimisasi yang dapat
     * dibalik bukan anonimisasi.
     */
    public function anonymisedEmail(): string
    {
        return sprintf('dihapus-%d-%s@dihapus.invalid', $this->getKey(), Str::lower(Str::random(12)));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    public function isStaff(): bool
    {
        return $this->role === UserRole::Staff;
    }

    public function isMentor(): bool
    {
        return $this->role === UserRole::Mentor;
    }

    public function isParticipant(): bool
    {
        return $this->role === UserRole::Participant;
    }

    /**
     * @return HasOne<ParticipantProfile, $this>
     */
    public function participantProfile(): HasOne
    {
        return $this->hasOne(ParticipantProfile::class);
    }

    /**
     * @return HasOne<MentorProfile, $this>
     */
    public function mentorProfile(): HasOne
    {
        return $this->hasOne(MentorProfile::class);
    }

    /**
     * Apakah pengguna memegang salah satu peran yang diberikan.
     */
    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
