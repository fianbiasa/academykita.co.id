<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Http\Controllers\Admin;

use App\Modules\Platform\Contracts\ActivityRecorder;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use App\Rules\NomorWhatsAppSah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Inertia\Response;

/**
 * Manajemen akun. Khusus Owner — Staf tidak boleh mengubah peran orang lain.
 */
class UserController
{
    public function __construct(private readonly ActivityRecorder $audit) {}

    public function index(Request $request): Response
    {
        return inertia('admin/users/index', [
            'users' => User::query()
                ->when($request->string('peran')->toString(), fn ($q, $role) => $q->where('role', $role))
                ->when($request->string('cari')->toString(), fn ($q, $term) => $q->where(
                    fn ($w) => $w->where('name', 'like', cari_like($term))->orWhere('email', 'like', cari_like($term)),
                ))
                ->orderByRaw("CASE role WHEN 'owner' THEN 0 WHEN 'staff' THEN 1 WHEN 'mentor' THEN 2 ELSE 3 END")
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'jobTitle' => $user->job_title,
                    'role' => $user->role->value,
                    'roleLabel' => $user->role->label(),
                    'isActive' => $user->is_active,
                    'lastLoginAt' => $user->last_login_at?->toDateTimeString(),
                ]),
            'roles' => array_map(
                fn (UserRole $role): array => ['value' => $role->value, 'label' => $role->label()],
                UserRole::cases(),
            ),
            'filters' => [
                'peran' => $request->string('peran')->toString(),
                'cari' => $request->string('cari')->toString(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:180', Rule::unique('users', 'email')],
            /*
             * Ditolak di sini, bukan dibakukan diam-diam oleh model.
             * Nomor yang tidak masuk akal sebagai seluler Indonesia
             * tersimpan sebagai null, dan akun peserta tanpa nomor tidak
             * akan pernah dapat masuk lewat WhatsApp — tanpa seorang pun
             * tahu sebabnya.
             */
            'phone' => ['nullable', 'string', 'max:25', new NomorWhatsAppSah],
            'job_title' => ['nullable', 'string', 'max:120'],
            'role' => ['required', new Enum(UserRole::class)],
            'password' => ['required', Password::defaults()],
        ], [], [
            'name' => 'nama',
            'email' => 'email',
            'role' => 'peran',
            'password' => 'kata sandi',
        ]);

        $user = User::create([
            ...$validated,
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
        ]);

        $this->audit->record(
            action: 'user.created',
            subject: $user,
            description: "Akun {$user->email} dibuat dengan peran {$user->role->label()}.",
            properties: ['email' => $user->email, 'peran' => $user->role->value],
        );

        return back()->with('success', 'Akun berhasil dibuat.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:180', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:25', new NomorWhatsAppSah],
            'job_title' => ['nullable', 'string', 'max:120'],
            'role' => ['required', new Enum(UserRole::class)],
            'is_active' => ['boolean'],
        ], [], ['name' => 'nama', 'email' => 'email', 'role' => 'peran']);

        // Owner terakhir tidak boleh diturunkan atau dinonaktifkan — tanpa Owner
        // tidak ada yang bisa mengelola akun dan pengaturan sistem lagi.
        if ($user->isOwner() && $this->wouldRemoveLastOwner($user, $validated)) {
            return back()->withErrors([
                'role' => 'Tidak dapat mengubah Owner terakhir. Tunjuk Owner lain terlebih dahulu.',
            ]);
        }

        $peranSebelumnya = $user->role;
        $aktifSebelumnya = $user->is_active;

        $user->update($validated);

        /*
         * Hanya perubahan peran dan status aktif yang dicatat. Mengoreksi
         * ejaan nama bukan tindakan sensitif, dan jejak audit yang penuh
         * hal sepele tidak terbaca ketika benar-benar dibutuhkan.
         */
        $user->refresh();

        if ($user->role !== $peranSebelumnya || $user->is_active !== $aktifSebelumnya) {
            $this->audit->record(
                action: 'user.access_changed',
                subject: $user,
                description: "Akses akun {$user->email} diubah.",
                properties: [
                    'peran' => [
                        'sebelum' => $peranSebelumnya->value,
                        'sesudah' => $user->role->value,
                    ],
                    'aktif' => [
                        'sebelum' => $aktifSebelumnya,
                        'sesudah' => $user->is_active,
                    ],
                ],
            );
        }

        return back()->with('success', 'Akun berhasil diperbarui.');
    }

    /**
     * Menyetel kata sandi baru untuk akun lain.
     *
     * Pemulihan lewat email tetap ada di halaman publik, tetapi tidak
     * selalu sampai: sebagian peserta memakai email perusahaan yang
     * menyaring surat otomatis, atau kotak surat yang tidak lagi
     * diaksesnya. Tanpa jalan ini, akunnya hanya bisa ditolong dengan
     * membuat akun baru — dan riwayat pelatihan beserta sertifikatnya
     * tertinggal di akun lama.
     *
     * Token "ingat saya" diputar ulang. Tanpa itu, peramban yang sudah
     * menyimpan centang "Ingat saya" tetap dapat masuk memakai kata
     * sandi lama — justru pada akun yang kata sandinya baru saja
     * disetel ulang karena diduga dipakai orang lain.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [], ['password' => 'kata sandi baru']);

        $user->forceFill([
            'password' => Hash::make((string) $request->string('password')),
            'remember_token' => Str::random(60),
        ])->save();

        /*
         * Kata sandinya sendiri TIDAK dicatat, juga tidak panjangnya —
         * jejak audit dapat dibaca siapa pun yang membuka halamannya,
         * dan yang perlu diketahui hanyalah siapa menyetel ulang milik
         * siapa, kapan.
         */
        $this->audit->record(
            action: 'user.password_reset',
            subject: $user,
            description: "Kata sandi akun {$user->email} disetel ulang oleh Owner.",
            properties: ['email' => $user->email],
        );

        return back()->with('success', "Kata sandi {$user->name} berhasil disetel ulang.");
    }

    /**
     * Menghapus akun.
     *
     * Penghapusannya lunak: barisnya tetap ada, sehingga pendaftaran,
     * presensi, dan sertifikat yang menunjuk akun ini tidak ikut hilang
     * dan sertifikatnya tetap dapat diverifikasi publik. Yang berhenti
     * adalah kemampuan masuk — Laravel menerapkan global scope
     * SoftDeletes saat mengambil pengguna, sehingga sesi yang sedang
     * berjalan pun langsung terputus.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        /*
         * Satu pagar ini sudah cukup menjamin selalu tersisa Owner aktif.
         *
         * Rutenya dijaga middleware `role:owner`, yang juga menolak akun
         * nonaktif — jadi pelakunya SELALU Owner yang aktif. Bila
         * sasarannya orang lain, pelaku sendiri sudah menjadi Owner aktif
         * yang tersisa; bila sasarannya dirinya sendiri, baris di bawah
         * yang menahannya.
         *
         * Pemeriksaan "Owner terakhir" tersendiri pernah berdiri di sini
         * dan ternyata tidak pernah terjangkau: mencabutnya tidak
         * menggagalkan satu tes pun. Dibuang, bukan dibiarkan sebagai
         * pagar yang tampak menjaga sesuatu padahal tidak.
         */
        if ($request->user()->is($user)) {
            return back()->withErrors([
                'hapus' => 'Anda tidak dapat menghapus akun Anda sendiri. Minta Owner lain melakukannya.',
            ]);
        }

        $user->delete();

        $this->audit->record(
            action: 'user.deleted',
            subject: $user,
            description: "Akun {$user->email} dihapus.",
            properties: ['email' => $user->email, 'peran' => $user->role->value],
        );

        return back()->with('success', "Akun {$user->name} berhasil dihapus.");
    }

    private function isLastActiveOwner(User $user): bool
    {
        return User::where('role', UserRole::Owner->value)
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->doesntExist();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function wouldRemoveLastOwner(User $user, array $data): bool
    {
        $losesOwnership = $data['role'] !== UserRole::Owner->value
            || ($data['is_active'] ?? true) === false;

        if (! $losesOwnership) {
            return false;
        }

        return $this->isLastActiveOwner($user);
    }
}
