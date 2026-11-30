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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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
            'phone' => ['nullable', 'string', 'max:25'],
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
            'phone' => ['nullable', 'string', 'max:25'],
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
     * @param  array<string, mixed>  $data
     */
    private function wouldRemoveLastOwner(User $user, array $data): bool
    {
        $losesOwnership = $data['role'] !== UserRole::Owner->value
            || ($data['is_active'] ?? true) === false;

        if (! $losesOwnership) {
            return false;
        }

        return User::where('role', UserRole::Owner->value)
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->doesntExist();
    }
}
