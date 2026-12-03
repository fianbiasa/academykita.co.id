<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Middleware;

use App\Modules\Affiliate\Models\Affiliate;
use App\Modules\Content\Services\MenuSitus;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Enums\SupportedLocale;
use App\Modules\Platform\Services\Turnstile;
use App\Modules\Platform\Services\UiTranslations;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                /*
                 * append('avatar') tegas, bukan lewat $appends di model.
                 * Atributnya memeriksa keberadaan Gravatar lewat jaringan
                 * pada pemanggilan pertama untuk sebuah alamat; di sini ia
                 * hanya dipanggil sekali, untuk pengguna yang sedang masuk.
                 */
                'user' => $request->user()?->append('avatar'),
                /*
                 * Menu Afiliasi muncul karena ADANYA profil afiliat, bukan
                 * karena peran: `users.role` hanya menampung satu nilai,
                 * sehingga menjadikan afiliasi sebagai peran akan memaksa
                 * mentor yang juga merujuk untuk memilih salah satu.
                 *
                 * Ditunda sebagai closure agar kuerinya tidak berjalan
                 * pada permintaan tamu, yang merupakan mayoritas.
                 */
                'isAffiliate' => fn (): bool => $request->user() !== null
                    && Affiliate::query()->where('user_id', $request->user()->id)->exists(),
            ],
            /*
             * Awalan alamat berkas unggahan. Dibagikan supaya sisi klien
             * tidak perlu menulisnya keras — `/storage` ditolak sebagian
             * hosting, dan menggantinya mustahil bila awalan itu tersebar
             * di belasan komponen.
             */
            'mediaBase' => (string) config('filesystems.disks.public.url'),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'company' => fn (): array => $this->company(),
            /*
             * Hanya site key yang dikirim — nilainya memang dimaksudkan
             * tampil di HTML. Secret key tidak pernah meninggalkan
             * server. Dikirim mati (false) ketika Turnstile belum
             * dinyalakan atau kuncinya belum dipasang, sehingga
             * komponennya tidak memuat skrip Cloudflare sama sekali.
             */
            'turnstile' => fn (): array => [
                'enabled' => app(Turnstile::class)->enabled(),
                'siteKey' => app(Turnstile::class)->siteKey(),
            ],
            /*
             * Susunan menu situs publik, datang dari basis data supaya
             * staf dapat menempatkan halaman statisnya sendiri di sana.
             *
             * Closure, dan isinya dibaca dari cache: menu ini dirender
             * di setiap halaman publik, dan mengueri tiga tempat menu
             * pada setiap permintaan hanya menambah beban tanpa
             * menambah apa pun yang berubah.
             */
            'menu' => fn (): array => app(MenuSitus::class)->untukLokal($this->locale()),
            'locale' => $this->localeProp(),
            /*
             * Kamus antarmuka dikirim sebagai once prop: ratusan baris
             * teks tidak perlu ikut setiap kunjungan halaman, dan klien
             * sudah mengingatnya sejak permintaan pertama.
             *
             * Kuncinya memuat kode bahasanya. Tanpa itu, klien yang sudah
             * mengingat kamus Indonesia akan menganggap dirinya punya
             * kamus yang benar setelah pengunjung berpindah ke Inggris,
             * dan server tidak akan pernah mengirim penggantinya.
             */
            'translations' => Inertia::once(
                fn (): array => app(UiTranslations::class)->forLocale($this->locale()),
            )->as('translations:'.$this->locale()->value),
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }

    /**
     * Bahasa aktif beserta daftar bahasa yang dapat dipilih.
     *
     * Daftarnya ikut dikirim — bukan ditulis ulang di React — supaya
     * menambah bahasa ketiga cukup dilakukan di satu enum, dan pengalih
     * bahasanya langsung menampilkannya.
     *
     * @return array{current: string, tag: string, available: list<array{value: string, label: string, short: string, url: string}>}
     */
    protected function localeProp(): array
    {
        $current = $this->locale();

        return [
            'current' => $current->value,
            'tag' => $current->bcp47(),
            'available' => array_map(
                fn (SupportedLocale $locale): array => [
                    'value' => $locale->value,
                    'label' => $locale->label(),
                    'short' => $locale->shortLabel(),
                    'url' => route('locale.switch', $locale->value),
                ],
                SupportedLocale::cases(),
            ),
        ];
    }

    /**
     * Bahasa yang sedang aktif untuk permintaan ini.
     *
     * Dibaca dari App, bukan dari sesi secara langsung, agar nilainya
     * selalu sama dengan yang dipakai `__()` di sisi server dan atribut
     * `lang` di elemen <html>.
     */
    protected function locale(): SupportedLocale
    {
        return SupportedLocale::tryFrom(app()->getLocale()) ?? SupportedLocale::default();
    }

    /**
     * Data lembaga yang dipakai header dan footer di setiap halaman.
     *
     * Dibungkus closure agar hanya dievaluasi saat prop benar-benar dikirim,
     * dan dibaca dari cache pengaturan sehingga tidak menambah query per request.
     *
     * @return array<string, mixed>
     */
    protected function company(): array
    {
        $settings = app(SettingStore::class);

        return [
            'name' => $settings->get('company.name'),
            'shortName' => $settings->get('company.short_name'),
            'legalName' => $settings->get('company.legal_name'),
            'operationalStatus' => $settings->get('company.operational_status'),
            'tagline' => $settings->get('company.tagline'),
            'ahuNumber' => $settings->get('company.ahu_number'),
            'nib' => $settings->get('company.nib'),
            'npwp' => $settings->get('company.npwp'),
            'address' => $settings->get('contact.address'),
            'email' => $settings->get('contact.email'),
            'whatsapp' => $settings->get('contact.whatsapp'),
            'phones' => $settings->get('contact.phones', []),
            'instagram' => $settings->get('social.instagram'),
            'facebook' => $settings->get('social.facebook'),
            'linkedin' => $settings->get('social.linkedin'),
            'bankName' => $settings->get('payment.bank_name'),
            'bankAccountNumber' => $settings->get('payment.bank_account_number'),
            'bankAccountName' => $settings->get('payment.bank_account_name'),
        ];
    }
}
