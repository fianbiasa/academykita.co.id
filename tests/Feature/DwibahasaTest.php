<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Modules\Catalog\Enums\CertificationBody;
use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Catalog\Models\TrainingField;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Certification\Enums\CertificateIssuer;
use App\Modules\Certification\Enums\CertificateStatus;
use App\Modules\Certification\Enums\CertificateType;
use App\Modules\Event\Enums\EventRegistrationStatus;
use App\Modules\Event\Enums\EventStatus;
use App\Modules\Event\Enums\EventType;
use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Enums\CourseLevel;
use App\Modules\Learning\Enums\LessonType;
use App\Modules\Platform\Enums\SupportedLocale;
use App\Modules\Platform\Services\UiTranslations;
use App\Modules\Scheduling\Enums\BatchStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Pengalih bahasa ID/EN dan kamus antarmuka yang dikirim ke peramban.
 */
class DwibahasaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function halaman_publik_berbahasa_indonesia_secara_bawaan(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('locale.current', 'id')
                ->where('locale.tag', 'id-ID')
                ->where('translations.nav.home', 'Beranda'));
    }

    #[Test]
    public function mengganti_bahasa_mengubah_kamus_yang_dikirim(): void
    {
        $this->get(route('locale.switch', 'en'))->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('locale.current', 'en')
                ->where('locale.tag', 'en-US')
                ->where('translations.nav.home', 'Home'));
    }

    #[Test]
    public function pilihan_bahasa_bertahan_antar_permintaan(): void
    {
        $this->get(route('locale.switch', 'en'));

        $this->get(route('schemes.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('locale.current', 'en'));
    }

    #[Test]
    public function atribut_lang_pada_html_ikut_berganti(): void
    {
        $this->get(route('locale.switch', 'en'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="en"', false);
    }

    /**
     * Pratinjau tautan di WhatsApp dan media sosial dibaca dari HTML yang
     * dikirim server, bukan dari React. Tag ini dulu dipaku id_ID.
     */
    #[Test]
    public function og_locale_mengikuti_bahasa_aktif(): void
    {
        $this->get(route('home'))->assertSee('content="id_ID"', false);

        $this->get(route('locale.switch', 'en'));

        $this->get(route('home'))->assertSee('content="en_US"', false);
    }

    #[Test]
    public function bahasa_yang_tidak_didukung_ditolak(): void
    {
        $this->get('/bahasa/de')->assertNotFound();

        $this->get(route('home'))
            ->assertInertia(fn ($page) => $page->where('locale.current', 'id'));
    }

    /**
     * Nilai sesi dapat berumur lebih panjang daripada daftar bahasa yang
     * didukung. Sebuah kode yang sudah dihapus tidak boleh menjatuhkan
     * setiap halaman, cukup jatuh ke bahasa bawaan.
     */
    #[Test]
    public function kode_bahasa_sampah_di_sesi_jatuh_ke_bawaan(): void
    {
        $this->withSession([SetLocale::SESSION_KEY => 'klingon'])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('locale.current', 'id'));
    }

    /**
     * Halaman asal diambil dari Referer ketika sesi belum menyimpannya.
     * Tanpa pemeriksaan host, pengalih bahasa menjadi pengalih terbuka.
     */
    #[Test]
    public function tidak_mengalihkan_ke_situs_luar(): void
    {
        $this->get(route('locale.switch', 'en'), ['referer' => 'https://situs-jahat.example/phishing'])
            ->assertRedirect(route('home'));
    }

    #[Test]
    public function kembali_ke_halaman_asal_di_situs_sendiri(): void
    {
        $this->get(route('locale.switch', 'en'), ['referer' => route('schemes.index')])
            ->assertRedirect(route('schemes.index'));
    }

    // --- Isi katalog ---------------------------------------------------------

    #[Test]
    public function nama_skema_mengikuti_bahasa_aktif(): void
    {
        TrainingScheme::factory()->create([
            'name' => 'Ahli K3 Umum',
            'name_en' => 'General OHS Expert',
            'is_published' => true,
        ]);

        $this->get(route('schemes.index'))
            ->assertInertia(fn ($page) => $page
                ->where('schemes.data.0.name', 'Ahli K3 Umum')
                ->where('schemes.data.0.nameEn', 'General OHS Expert'));

        $this->get(route('locale.switch', 'en'));

        /*
         * Terbalik, bukan hilang: nama Indonesialah yang tercetak di
         * sertifikatnya, jadi pembacanya tetap perlu melihatnya — kini
         * sebagai anak judul.
         */
        $this->get(route('schemes.index'))
            ->assertInertia(fn ($page) => $page
                ->where('schemes.data.0.name', 'General OHS Expert')
                ->where('schemes.data.0.nameEn', 'Ahli K3 Umum'));
    }

    /**
     * Daftar bidang di beranda disimpan di cache selama satu jam. Tanpa
     * kode bahasa di kunci cache-nya, nama yang pertama kali mengisi cache
     * akan disajikan kepada semua orang — termasuk kepada pembaca yang
     * memilih bahasa satunya.
     */
    #[Test]
    public function cache_bidang_di_beranda_dipisah_per_bahasa(): void
    {
        TrainingField::factory()->create([
            'name' => 'K3 Umum & Migas',
            'name_en' => 'General & Oil Gas OHS',
            'is_published' => true,
        ]);

        // Mengisi cache dalam bahasa Indonesia lebih dahulu.
        $this->get(route('home'))
            ->assertInertia(fn ($page) => $page->where('fields.0.name', 'K3 Umum & Migas'));

        $this->get(route('locale.switch', 'en'));

        $this->get(route('home'))
            ->assertInertia(fn ($page) => $page->where('fields.0.name', 'General & Oil Gas OHS'));
    }

    // --- Kamus ---------------------------------------------------------------

    /**
     * Terjemahan boleh tertinggal sebagian. Kunci yang belum ada di berkas
     * Inggris harus jatuh ke kalimat Indonesianya, bukan tampil sebagai
     * nama kuncinya di tengah halaman.
     */
    #[Test]
    public function kunci_yang_belum_diterjemahkan_jatuh_ke_bahasa_indonesia(): void
    {
        Lang::addLines(['ui.nav.belum_diterjemahkan' => 'Hanya ada di Indonesia'], 'id');

        $kamus = app(UiTranslations::class)->forLocale(SupportedLocale::English);

        $this->assertSame('Hanya ada di Indonesia', $kamus['nav']['belum_diterjemahkan']);
        $this->assertSame('Home', $kamus['nav']['home']);
    }

    /**
     * Setiap kunci Inggris harus punya pasangan di berkas Indonesia.
     * Kunci yatim adalah kunci salah ketik: ia tidak pernah terpakai, dan
     * penggabungan di atas membuatnya tidak pernah terlihat salah.
     */
    #[Test]
    public function tidak_ada_kunci_inggris_tanpa_pasangan_indonesia(): void
    {
        $yatim = array_diff(
            $this->flatKeys(require lang_path('en/ui.php')),
            $this->flatKeys(require lang_path('id/ui.php')),
        );

        $this->assertSame([], array_values($yatim));
    }

    /**
     * Pengganti `:nama` harus sama di kedua bahasa. Yang hilang di satu
     * sisi menghasilkan kalimat tanpa angkanya — "seats left" tanpa
     * jumlahnya — dan tidak ada yang menggagalkan apa pun saat itu.
     */
    #[Test]
    public function pengganti_sama_di_kedua_bahasa(): void
    {
        $id = $this->flatLines(require lang_path('id/ui.php'));
        $en = $this->flatLines(require lang_path('en/ui.php'));

        $beda = [];

        foreach ($en as $kunci => $teks) {
            $diInggris = $this->placeholders($teks);
            $diIndonesia = $this->placeholders($id[$kunci] ?? '');

            if ($diInggris !== $diIndonesia) {
                $beda[] = sprintf(
                    '%s — id: [%s], en: [%s]',
                    $kunci,
                    implode(', ', $diIndonesia),
                    implode(', ', $diInggris),
                );
            }
        }

        $this->assertSame([], $beda, "Pengganti berbeda:\n".implode("\n", $beda));
    }

    /**
     * @param  array<string, mixed>  $lines
     * @return list<string>
     */
    private function flatKeys(array $lines): array
    {
        return array_keys($this->flatLines($lines));
    }

    /**
     * @param  array<string, mixed>  $lines
     * @return array<string, string>
     */
    private function flatLines(array $lines, string $prefix = ''): array
    {
        $flat = [];

        foreach ($lines as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            if (is_array($value)) {
                $flat += $this->flatLines($value, $path);

                continue;
            }

            $flat[$path] = (string) $value;
        }

        return $flat;
    }

    /**
     * @return list<string>
     */
    private function placeholders(string $text): array
    {
        preg_match_all('/:([a-z_]+)/', $text, $matches);

        $found = $matches[1];
        sort($found);

        return $found;
    }

    // --- Label enum ----------------------------------------------------------

    /**
     * Enum yang labelnya dibaca pengunjung, dipasangkan dengan grup kamusnya.
     *
     * @var array<class-string<\BackedEnum>, string>
     */
    private const ENUM_GROUPS = [
        CertificationBody::class => 'certification_body',
        DeliveryMode::class => 'delivery_mode',
        BatchStatus::class => 'batch_status',
        CourseLevel::class => 'course_level',
        CourseAccessType::class => 'course_access_type',
        LessonType::class => 'lesson_type',
        EventType::class => 'event_type',
        EventStatus::class => 'event_status',
        EventRegistrationStatus::class => 'event_registration_status',
        CertificateType::class => 'certificate_type',
        CertificateStatus::class => 'certificate_status',
        CertificateIssuer::class => 'certificate_issuer',
    ];

    #[Test]
    public function label_enum_mengikuti_bahasa_aktif(): void
    {
        $this->assertSame('Tatap Muka', DeliveryMode::Offline->label());
        $this->assertSame('Dicabut', CertificateStatus::Revoked->label());

        app()->setLocale('en');

        $this->assertSame('In Person', DeliveryMode::Offline->label());
        $this->assertSame('Revoked', CertificateStatus::Revoked->label());
    }

    /**
     * Sebuah case enum baru yang lupa didaftarkan di kamus tidak menghasilkan
     * galat apa pun — yang tampil di halaman adalah `ui.enums.event_type.foo`.
     * Pagar ini yang menangkapnya, di kedua bahasa.
     */
    #[Test]
    public function setiap_case_enum_punya_label_di_kedua_bahasa(): void
    {
        $hilang = [];

        foreach (['id', 'en'] as $locale) {
            app()->setLocale($locale);

            foreach (self::ENUM_GROUPS as $enum => $group) {
                foreach ($enum::cases() as $case) {
                    $kunci = 'ui.enums.'.$group.'.'.$case->value;

                    if ($case->label() === $kunci) {
                        $hilang[] = $locale.': '.$kunci;
                    }
                }
            }
        }

        $this->assertSame([], $hilang, "Label enum tanpa terjemahan:\n".implode("\n", $hilang));
    }
}
