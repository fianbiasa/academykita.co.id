<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Models;

use App\Modules\Platform\Contracts\AvatarResolver;
use App\Modules\Platform\Contracts\OperationalMail;
use App\Modules\Shared\Database\Factories\UserFactory;
use App\Modules\Shared\Enums\UserRole;
use App\Support\NomorWhatsApp;
use Carbon\CarbonImmutable;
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
use Illuminate\Support\Facades\URL;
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
 * @property Carbon|null $phone_verified_at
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
     * Alamat gambar profil, atau null bila tidak ada.
     *
     * Berkas yang diunggah menang bila ada; selebihnya Gravatar — dan
     * Gravatar hanya dikembalikan bila gambarnya memang ADA. Alamat yang
     * tidak punya Gravatar mengembalikan null, dan komponen Avatar
     * menampilkan inisial bermerek kita tanpa satu pun permintaan
     * jaringan yang gagal.
     *
     * TIDAK dipasang di `$appends`. Pemeriksaan keberadaannya menyentuh
     * jaringan pada pemanggilan pertama untuk sebuah alamat; bila ikut
     * setiap serialisasi, satu halaman daftar pengguna berisi dua puluh
     * baris akan menembakkan dua puluh permintaan. Yang membutuhkannya
     * hanya prop `auth.user`, dan di sana ia dipanggil dengan append()
     * secara tegas — satu kali, untuk satu orang.
     *
     * @return Attribute<string|null, never>
     */
    protected function avatar(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar_path === null
            ? app(AvatarResolver::class)->urlFor($this->email)
            : media_url($this->avatar_path));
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
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Nomor WhatsApp selalu tersimpan dalam bentuk baku `628…`.
     *
     * Di model, bukan di tiap formulir yang menuliskannya. Pendaftaran
     * mandiri sudah membakukannya sejak awal, tetapi Manajemen Akun,
     * pendaftaran manual, dan impor CSV menyimpan apa adanya — sehingga
     * nomor yang sama hidup sebagai `08…` bagi akun yang dibuatkan staf
     * dan `628…` bagi yang mendaftar sendiri.
     *
     * Akibatnya tidak terlihat sampai orangnya mencoba masuk: login
     * WhatsApp mencari `628…`, tidak menemukan apa pun, dan — karena
     * jawabannya sengaja sama bagi nomor terdaftar maupun tidak —
     * menjawab "kodenya sudah dikirim" atas kode yang tidak pernah ada.
     * Di produksi 3 Desember 2026 ada lima akun seperti itu.
     *
     * Yang tidak masuk akal sebagai nomor seluler Indonesia menjadi
     * null. Menyimpannya apa adanya hanya menunda penemuannya sampai
     * pesan pertama gagal terkirim; formulir yang memakai
     * NomorWhatsAppSah menolaknya lebih dulu, dengan pesan.
     */
    /**
     * @return Attribute<string|null, string|null>
     */
    protected function phone(): Attribute
    {
        return Attribute::set(
            fn (?string $value): ?string => NomorWhatsApp::baku($value),
        );
    }

    /**
     * Apakah kontak akun ini sudah terbukti milik pemiliknya.
     *
     * Dua jalan dianggap sama sahnya. Peserta membuktikannya lewat kode
     * WhatsApp saat mendaftar; staf dan pemilik lewat tautan email.
     * Menuntut keduanya hanya menambah tembok tanpa menambah bukti.
     *
     * Dipakai middleware `verified`, menggantikan pemeriksaan email
     * bawaan Laravel. Email tetap dicatat terpisah: menandainya
     * terverifikasi karena nomornya terbukti adalah kebohongan yang baru
     * ketahuan ketika sertifikat tidak pernah sampai.
     */
    public function sudahTerverifikasi(): bool
    {
        return $this->email_verified_at !== null || $this->phone_verified_at !== null;
    }

    public function tandaiNomorTerverifikasi(): void
    {
        $this->forceFill(['phone_verified_at' => now()])->save();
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

    /*
     * -------------------------------------------------------------------
     * Email autentikasi
     * -------------------------------------------------------------------
     *
     * Dua email ini dibangkitkan Laravel dan Fortify, dan secara bawaan
     * dikirim lewat kanal `mail` — yaitu mailer di config/mail.php. Di
     * produksi mailer itu bernilai `log`: suratnya ditulis ke
     * storage/logs/laravel.log dan tidak pernah sampai ke siapa pun,
     * tanpa satu pun galat yang terlihat.
     *
     * Seluruh email operasional KITA berjalan lewat kirim.id. Kedua email
     * ini sekarang ikut ke sana, sehingga ia memakai tata letak bermerek
     * yang sama, tercatat di log pengiriman yang sama, dan memotong kuota
     * yang sama.
     */

    /**
     * Tautan verifikasi alamat email setelah pendaftaran.
     */
    public function sendEmailVerificationNotification(): void
    {
        $menit = (int) config('auth.verification.expire', 60);

        app(OperationalMail::class)->queue(
            to: $this->email,
            subject: 'Verifikasi alamat email Anda',
            heading: 'Satu langkah lagi',
            view: 'emails.verify-email',
            data: [
                'name' => $this->name,
                'expiresInMinutes' => $menit,
            ],
            actionUrl: URL::temporarySignedRoute(
                'verification.verify',
                CarbonImmutable::now()->addMinutes($menit),
                [
                    'id' => $this->getKey(),
                    'hash' => sha1((string) $this->getEmailForVerification()),
                ],
            ),
            actionLabel: 'Verifikasi Email',
            /*
             * Kunci idempotensi memuat cap waktu permintaan, bukan hanya
             * id pengguna: pengguna yang menekan "kirim ulang" memang
             * berhak menerima surat kedua.
             */
            idempotencyKey: 'verify-email:'.$this->getKey().':'.CarbonImmutable::now()->timestamp,
            purpose: 'verifikasi-email',
            related: $this,
        );
    }

    /**
     * Tautan penyetelan ulang kata sandi.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $menit = (int) config('auth.passwords.users.expire', 60);

        app(OperationalMail::class)->queue(
            to: $this->email,
            subject: 'Setel ulang kata sandi Anda',
            heading: 'Permintaan kata sandi baru',
            view: 'emails.reset-password',
            data: [
                'name' => $this->name,
                'expiresInMinutes' => $menit,
            ],
            actionUrl: route('password.reset', ['token' => $token, 'email' => $this->email]),
            actionLabel: 'Setel Ulang Kata Sandi',
            idempotencyKey: 'reset-password:'.sha1($token),
            purpose: 'reset-kata-sandi',
            related: $this,
        );
    }
}
