<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Http\Controllers\Admin;

use App\Modules\Affiliate\Enums\AffiliateStatus;
use App\Modules\Affiliate\Enums\CommissionStatus;
use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Affiliate\Models\AffiliateCommissionRate;
use App\Modules\Affiliate\Services\AffiliateStatistics;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengelolaan akun afiliat oleh staf.
 *
 * Programnya khusus undangan: akun dibuat di sini, bukan lewat
 * pendaftaran publik. Membuat akun afiliat berarti membuat akun pengguna
 * sekaligus, karena afiliat harus bisa masuk untuk melihat tautan dan
 * saldonya.
 */
class AffiliateController
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Affiliate::class);

        return inertia('admin/affiliates/index', [
            'affiliates' => Affiliate::query()
                ->with('user:id,name,email')
                ->withCount('referrals')
                ->withSum(
                    ['commissions as pending_sum' => fn ($q) => $q->where('status', CommissionStatus::Pending->value)],
                    'amount',
                )
                ->withSum(
                    ['commissions as matured_sum' => fn ($q) => $q->where('status', CommissionStatus::Matured->value)],
                    'amount',
                )
                ->withSum(
                    ['commissions as paid_sum' => fn ($q) => $q->where('status', CommissionStatus::Paid->value)],
                    'amount',
                )
                ->when(
                    $request->string('cari')->toString(),
                    fn ($q, $term) => $q->where(
                        fn ($w) => $w->where('code', 'like', cari_like($term))
                            ->orWhere('business_name', 'like', cari_like($term))
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', cari_like($term))),
                    ),
                )
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Affiliate $affiliate): array => [
                    'id' => $affiliate->id,
                    'code' => $affiliate->code,
                    'name' => $affiliate->user?->name,
                    'email' => $affiliate->user?->email,
                    'businessName' => $affiliate->business_name,
                    'commissionRate' => $affiliate->commission_rate,
                    'status' => $affiliate->status->value,
                    'statusLabel' => $affiliate->status->label(),
                    'referralsCount' => $affiliate->referrals_count,
                    'pendingSum' => (string) ($affiliate->pending_sum ?? 0),
                    'maturedSum' => (string) ($affiliate->matured_sum ?? 0),
                    'paidSum' => (string) ($affiliate->paid_sum ?? 0),
                ]),
            'filters' => ['cari' => $request->string('cari')->toString()],
            'defaultRate' => setting('affiliate.commission_rate'),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Affiliate::class);

        return inertia('admin/affiliates/form', [
            'affiliate' => null,
            'suggestedCode' => Affiliate::generateCode(),
            'schemes' => $this->schemeOptions(),
            'rates' => [],
            'canSetRate' => Gate::allows('setRate', Affiliate::class),
            'statistics' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Affiliate::class);

        $data = $this->validated($request);

        /*
         * Dua jalur, bergantung apakah emailnya sudah punya akun.
         *
         * Afiliasi adalah profil yang MENEMPEL pada akun, bukan peran
         * kelima. Peserta yang sudah pernah ikut pelatihan, mentor, atau
         * siapa pun yang sudah terdaftar cukup ditempeli profilnya —
         * akunnya tidak digandakan dan kata sandinya tidak diganggu.
         *
         * Akun baru dibuat hanya bila emailnya memang belum dikenal.
         * Kata sandinya pun tidak diketik staf: afiliat menetapkannya
         * sendiri lewat tautan yang dikirim ke emailnya, karena staf yang
         * mengetikkan kata sandi orang lain berarti pernah mengetahuinya.
         */
        $user = User::query()->where('email', $data['email'])->first();
        $akunBaru = $user === null;

        if ($akunBaru) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Str::password(32),
                'role' => UserRole::Participant,
                'phone' => $data['phone'] ?? null,
                'is_active' => true,
            ]);
        }

        $affiliate = Affiliate::create([
            'user_id' => $user->id,
            'code' => $data['code'],
            'business_name' => $data['business_name'] ?? null,
            'commission_rate' => $data['commission_rate'] ?? null,
            'status' => AffiliateStatus::Active,
            'notes' => $data['notes'] ?? null,
            'approved_by' => $request->user()?->id,
        ]);

        if ($akunBaru) {
            /*
             * Tautan pembuatan kata sandi dikirim lewat broker bawaan, yang
             * pada aplikasi ini sudah diarahkan ke kirim.id. Staf tidak
             * pernah mengetahui kata sandi afiliat.
             *
             * Tidak dikirim untuk akun yang sudah ada: orangnya sudah punya
             * kata sandi, dan email "atur ulang kata sandi" yang datang
             * tiba-tiba hanya terbaca sebagai percobaan pembajakan.
             */
            Password::sendResetLink(['email' => $user->email]);
        }

        return to_route('admin.affiliates.edit', $affiliate->id)->with(
            'success',
            $akunBaru
                ? 'Akun afiliat dibuat. Tautan pembuatan kata sandi sudah dikirim ke emailnya.'
                : 'Profil afiliat ditempelkan ke akun '.$user->name.' yang sudah ada. Kata sandinya tidak diubah.',
        );
    }

    public function edit(Affiliate $affiliate): Response
    {
        Gate::authorize('update', $affiliate);

        $affiliate->load('user:id,name,email,phone');

        return inertia('admin/affiliates/form', [
            'affiliate' => [
                'id' => $affiliate->id,
                'code' => $affiliate->code,
                'name' => $affiliate->user?->name,
                'email' => $affiliate->user?->email,
                'phone' => $affiliate->user?->phone,
                'business_name' => $affiliate->business_name,
                'commission_rate' => $affiliate->commission_rate,
                'status' => $affiliate->status->value,
                'notes' => $affiliate->notes,
                'referralUrl' => route('home').'?ref='.$affiliate->code,
            ],
            'suggestedCode' => $affiliate->code,
            'schemes' => $this->schemeOptions(),
            'rates' => AffiliateCommissionRate::query()
                ->where('affiliate_id', $affiliate->id)
                ->get(['id', 'commissionable_type', 'commissionable_id', 'rate'])
                ->map(fn (AffiliateCommissionRate $rate): array => [
                    'id' => $rate->id,
                    'commissionableId' => $rate->commissionable_id,
                    'rate' => $rate->rate,
                ])
                ->all(),
            'canSetRate' => Gate::allows('setRate', Affiliate::class),
            /*
             * Statistik ditunda: staf yang membuka layar ini untuk
             * mengubah tarif tidak perlu menunggu enam kueri agregat.
             */
            'statistics' => Inertia::defer(
                fn (): array => app(AffiliateStatistics::class)->for($affiliate),
            ),
        ]);
    }

    public function update(Request $request, Affiliate $affiliate): RedirectResponse
    {
        Gate::authorize('update', $affiliate);

        $data = $this->validated($request, $affiliate);

        $affiliate->user?->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);

        $affiliate->update([
            'code' => $data['code'],
            'business_name' => $data['business_name'] ?? null,
            'commission_rate' => $data['commission_rate'] ?? null,
            'status' => $data['status'],
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', 'Akun afiliat diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Affiliate $affiliate = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            /*
             * Pada pembuatan, email yang sudah punya akun BUKAN kesalahan —
             * itulah cara menempelkan profil afiliat ke peserta atau mentor
             * yang sudah terdaftar. Yang dilarang hanya satu: akun yang
             * sudah menjadi afiliat, karena satu akun hanya boleh punya
             * satu profil.
             *
             * Pada penyuntingan aturannya berbeda. Di sana emailnya adalah
             * email akun yang sedang ditempeli, sehingga bentrokan dengan
             * akun lain memang harus ditolak.
             */
            'email' => $affiliate === null
                ? ['required', 'email', 'max:180', $this->belumMenjadiAfiliat()]
                : ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($affiliate->user_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            /*
             * Kode ikut masuk ke URL publik dan dibacakan lewat telepon.
             * Dibatasi huruf besar, angka, dan tanda hubung supaya tidak
             * ada kode yang berbeda hanya pada besar-kecilnya huruf.
             */
            'code' => [
                'required', 'string', 'max:32', 'regex:/^[A-Z0-9-]+$/',
                Rule::unique('affiliates', 'code')->ignore($affiliate?->id),
            ],
            'business_name' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::enum(AffiliateStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        /*
         * Tarif hanya boleh disentuh Owner. Staf yang mengisinya akan
         * ditolak di sini, bukan diam-diam diabaikan.
         */
        if (Gate::allows('setRate', Affiliate::class)) {
            $rules['commission_rate'] = ['nullable', 'numeric', 'min:0', 'max:100'];
        } else {
            $rules['commission_rate'] = ['prohibited'];
        }

        return $request->validate($rules, [
            'code.regex' => 'Kode hanya boleh berisi huruf besar, angka, dan tanda hubung.',
            'commission_rate.prohibited' => 'Hanya Owner yang dapat menetapkan tarif komisi.',
        ], [
            'name' => 'nama afiliat',
            'email' => 'email',
            'code' => 'kode rujukan',
            'business_name' => 'nama usaha',
            'commission_rate' => 'tarif komisi',
            'status' => 'status',
            'notes' => 'catatan',
        ]);
    }

    /**
     * Menolak email milik akun yang sudah punya profil afiliat.
     *
     * Pesannya sengaja menyebut akunnya, bukan sekadar "sudah digunakan".
     * Staf yang membaca "email sudah digunakan" akan mengira harus memakai
     * alamat lain — padahal yang benar adalah membuka afiliat yang sudah
     * ada.
     */
    private function belumMenjadiAfiliat(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $user = User::query()->where('email', $value)->first();

            if ($user === null) {
                return;
            }

            if (Affiliate::query()->where('user_id', $user->id)->exists()) {
                $fail("Akun {$user->name} sudah terdaftar sebagai afiliat. Buka datanya dari daftar afiliasi.");
            }
        };
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    private function schemeOptions(): array
    {
        $pilihan = TrainingScheme::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name'])
            ->map(fn (TrainingScheme $scheme): array => [
                'value' => $scheme->id,
                'label' => $scheme->code.' — '.$scheme->name,
            ])
            ->all();

        return array_values($pilihan);
    }
}
