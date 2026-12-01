<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Architecture;

use App\Providers\ModuleServiceProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Menegakkan batas antar modul.
 *
 * Tanpa tes ini, "modul" hanya akan menjadi folder. Setiap pelanggaran
 * batas menggagalkan build, bukan sekadar jadi catatan di dokumen.
 *
 * Grafik ketergantungan resmi ada di dokumentasi/ARSITEKTUR.md §3.
 */
class ModuleBoundaryTest extends TestCase
{
    /**
     * Modul apa saja yang boleh diimpor oleh tiap modul.
     *
     * Setiap modul selalu boleh mengimpor dirinya sendiri, Shared, dan
     * Platform. Platform adalah infrastruktur lintas domain (pengaturan,
     * penyimpanan media, audit) dan tidak bergantung pada modul domain mana
     * pun, sehingga tidak dapat menimbulkan dependensi melingkar. Aturan
     * Contracts tetap berlaku: perilakunya hanya boleh disentuh lewat
     * Platform\Contracts.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED_DEPENDENCIES = [
        'Shared' => [],
        'Catalog' => [],
        /*
         * Scheduling menyentuh Corporate karena `batches.company_id`
         * menandai batch privat milik satu perusahaan: batch in-house
         * yang sengaja disembunyikan dari jadwal publik. Kolomnya sudah
         * ada sejak F0 dan sudah disaring `publiclyVisible()`, hanya
         * saja perusahaannya tidak pernah dapat dipilih karena modulnya
         * tidak boleh disentuh.
         *
         * Preseden yang sama sudah diambil untuk Enrollment, yang
         * memegang `enrollments.company_id` dengan alasan identik.
         * Arahnya tetap satu — Corporate tidak mengimpor Scheduling —
         * sehingga grafiknya tidak melingkar.
         */
        'Scheduling' => ['Catalog', 'Corporate'],
        'Enrollment' => ['Catalog', 'Scheduling', 'Corporate', 'Billing'],
        'Billing' => [],
        /*
         * Learning menyentuh Enrollment karena akses kelas lahir dari
         * pendaftaran batch: `course_enrollments.enrollment_id` menyimpan
         * asalnya, dan pemberian aksesnya dipicu event milik Enrollment.
         * Arahnya tetap satu — Enrollment tidak boleh menyentuh Learning —
         * sehingga grafiknya tidak melingkar.
         */
        /*
         * Billing ditambahkan ketika kelas online mulai dapat dibeli
         * langsung: tagihannya diterbitkan lewat Billing\Contracts\
         * PaymentCreator, dan aksesnya dibuka oleh pendengar
         * PaymentSucceeded. Arahnya tetap satu — Billing tidak tahu
         * apa pun tentang Learning.
         */
        'Learning' => ['Catalog', 'Enrollment', 'Billing'],
        'Certification' => ['Catalog', 'Enrollment'],
        'Corporate' => ['Catalog'],
        /*
         * Event menyentuh Billing karena event berbayar menerbitkan
         * tagihan lewat Billing\Contracts\PaymentCreator, dan
         * `payments.payable` polimorfik menunjuk balik ke pendaftarannya.
         * Arahnya satu — Billing tidak tahu apa pun tentang Event.
         */
        'Event' => ['Catalog', 'Billing'],
        'Content' => ['Catalog'],
        /*
         * Affiliate duduk di atas seluruh modul komersial: ia mendengarkan
         * event Billing dan Enrollment, lalu membaca Catalog dan Event
         * untuk mengetahui apa yang dirujuk dan berapa tarifnya. Arahnya
         * satu — tidak ada modul yang bergantung pada Affiliate — sehingga
         * grafiknya tetap tidak melingkar.
         */
        'Affiliate' => ['Billing', 'Enrollment', 'Catalog', 'Event', 'Learning', 'Scheduling'],
        'Platform' => [],
    ];

    #[Test]
    public function setiap_modul_hanya_mengimpor_modul_yang_diizinkan(): void
    {
        $violations = [];

        foreach (self::ALLOWED_DEPENDENCIES as $module => $allowed) {
            $permitted = [...$allowed, $module, 'Shared', 'Platform'];

            foreach ($this->importsOf($module) as $file => $imported) {
                foreach ($imported as $target) {
                    if (! in_array($target, $permitted, true)) {
                        $violations[] = sprintf(
                            '%s mengimpor %s (hanya boleh: %s) — %s',
                            $module,
                            $target,
                            implode(', ', $permitted),
                            $file,
                        );
                    }
                }
            }
        }

        $this->assertSame([], $violations, "Pelanggaran batas modul:\n".implode("\n", $violations));
    }

    /**
     * Model boleh diimpor lintas modul karena relasi Eloquent membutuhkan
     * kelas modelnya — belongsTo(TrainingScheme::class) tidak bisa memakai
     * interface. Yang dijaga adalah PERILAKU: Actions dan Services sebuah
     * modul hanya boleh disentuh lewat Contracts-nya.
     *
     * Modul mana yang boleh disentuh sama sekali tetap diatur tes pertama.
     */
    #[Test]
    public function perilaku_modul_lain_hanya_disentuh_lewat_contracts(): void
    {
        $violations = [];

        foreach (array_keys(self::ALLOWED_DEPENDENCIES) as $module) {
            foreach ($this->sourceFiles($module) as $file) {
                $contents = (string) file_get_contents($file->getPathname());

                preg_match_all(
                    '/^use\s+App\\\\Modules\\\\(\w+)\\\\(Actions|Services)\\\\/m',
                    $contents,
                    $matches,
                    PREG_SET_ORDER,
                );

                foreach ($matches as [$statement, $target, $layer]) {
                    if ($target === $module || $target === 'Shared') {
                        continue;
                    }

                    $violations[] = sprintf(
                        '%s memanggil %s\\%s secara langsung — gunakan %s\\Contracts — %s',
                        $module,
                        $target,
                        $layer,
                        $target,
                        $this->relative($file),
                    );
                }
            }
        }

        $this->assertSame(
            [],
            $violations,
            "Perilaku modul lain hanya boleh disentuh lewat Contracts:\n".implode("\n", $violations),
        );
    }

    #[Test]
    public function seluruh_modul_punya_service_provider(): void
    {
        foreach (ModuleServiceProvider::MODULES as $module) {
            $this->assertFileExists(
                $this->modulePath($module)."/{$module}ServiceProvider.php",
                "Modul {$module} tidak punya ServiceProvider.",
            );
        }
    }

    #[Test]
    public function daftar_modul_sinkron_dengan_direktori_di_disk(): void
    {
        $onDisk = array_map(
            'basename',
            array_filter(glob(base_path_test('app/Modules/*')) ?: [], 'is_dir'),
        );

        sort($onDisk);
        $declared = ModuleServiceProvider::MODULES;
        sort($declared);

        $this->assertSame(
            $declared,
            $onDisk,
            'Direktori modul di disk tidak cocok dengan ModuleServiceProvider::MODULES.',
        );
    }

    /**
     * Modul apa saja yang diimpor oleh sebuah modul, dikelompokkan per berkas.
     *
     * @return array<string, list<string>>
     */
    private function importsOf(string $module): array
    {
        $result = [];

        foreach ($this->sourceFiles($module) as $file) {
            preg_match_all(
                '/^use\s+App\\\\Modules\\\\(\w+)\\\\/m',
                (string) file_get_contents($file->getPathname()),
                $matches,
            );

            $targets = array_values(array_unique(array_filter(
                $matches[1],
                fn (string $target): bool => $target !== $module,
            )));

            if ($targets !== []) {
                $result[$this->relative($file)] = $targets;
            }
        }

        return $result;
    }

    /**
     * @return list<SplFileInfo>
     */
    private function sourceFiles(string $module): array
    {
        $path = $this->modulePath($module);

        if (! is_dir($path)) {
            return [];
        }

        $files = [];

        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path)) as $file) {
            if ($file->isFile() && $file->getExtension() === 'php' && ! str_contains($file->getPathname(), '/Tests/')) {
                $files[] = clone $file;
            }
        }

        return $files;
    }

    private function modulePath(string $module): string
    {
        return base_path_test("app/Modules/{$module}");
    }

    private function relative(SplFileInfo $file): string
    {
        return str_replace(base_path_test('').'/', '', $file->getPathname());
    }
}

if (! function_exists('Tests\Architecture\base_path_test')) {
    function base_path_test(string $path = ''): string
    {
        return rtrim(dirname(__DIR__, 2).'/'.ltrim($path, '/'), '/');
    }
}
