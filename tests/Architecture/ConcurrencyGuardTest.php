<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Menjaga bagian kritis yang tidak dapat dibuktikan oleh pengujian biasa.
 *
 * SQLite mengompilasi `lockForUpdate()` menjadi string kosong — lihat
 * Illuminate\Database\Query\Grammars\SQLiteGrammar::compileLock(). Kuncinya
 * baru benar-benar berlaku di MySQL, yang dipakai produksi. Artinya tidak
 * ada tes yang dijalankan di mesin pengembang maupun CI yang mampu menangkap
 * hilangnya kunci itu: perebutan kursi terakhir akan tetap lolos di SQLite.
 *
 * Karena itu invariannya dijaga pada sumbernya, dengan cara yang sama seperti
 * ModuleBoundaryTest menjaga batas antar modul. Tes ini gagal bila seseorang
 * menghapus penguncian atau memindahkannya ke luar transaksi.
 */
class ConcurrencyGuardTest extends TestCase
{
    /**
     * Berkas yang bagian kritisnya wajib mengunci baris, beserta model yang
     * dikunci. Menambah jalur baru yang memperebutkan sumber daya terbatas
     * berarti menambahkannya ke sini juga.
     *
     * @var array<string, string>
     */
    private const CRITICAL_SECTIONS = [
        'app/Modules/Enrollment/Actions/CreateEnrollment.php' => 'Batch',
        'app/Modules/Event/Actions/RegisterForEvent.php' => 'Event',
        'app/Modules/Event/Actions/CheckInRegistration.php' => 'EventRegistration',
        'app/Modules/Event/Listeners/ConfirmRegistrationOnPayment.php' => 'EventRegistration',
        'app/Modules/Enrollment/Listeners/MarkEnrollmentPaid.php' => 'Enrollment',
        'app/Modules/Billing/Actions/CreatePayment.php' => 'Payment',
        'app/Modules/Billing/Actions/VerifyManualPayment.php' => 'Payment',
        'app/Modules/Billing/Actions/RecordGatewayCallback.php' => 'Payment',
        'app/Modules/Billing/Jobs/SyncPaymentStatus.php' => 'Payment',
        'app/Modules/Learning/Actions/StartQuizAttempt.php' => 'QuizAttempt',
        'app/Modules/Learning/Actions/RecalculateCourseProgress.php' => 'CourseEnrollment',
    ];

    #[Test]
    public function bagian_kritis_mengunci_barisnya_di_dalam_transaksi(): void
    {
        $violations = [];

        foreach (self::CRITICAL_SECTIONS as $path => $model) {
            $contents = $this->read($path);

            if (! str_contains($contents, 'lockForUpdate()')) {
                $violations[] = "{$path} tidak lagi mengunci baris {$model}.";

                continue;
            }

            if (! str_contains($contents, 'DB::transaction')) {
                $violations[] = "{$path} mengunci baris tanpa transaksi — kuncinya langsung dilepas.";
            }
        }

        $this->assertSame(
            [],
            $violations,
            "Bagian kritis kehilangan penguncian baris:\n".implode("\n", $violations),
        );
    }

    /**
     * Kuota hanya boleh dihitung dari baris yang sudah terkunci.
     *
     * Menghitung dari $batch yang diterima sebagai argumen membaca keadaan
     * sebelum kunci dipegang, sehingga dua pendaftar bersamaan sama-sama
     * membaca "sisa satu kursi".
     */
    #[Test]
    public function kuota_dihitung_dari_baris_batch_yang_terkunci(): void
    {
        $contents = $this->read('app/Modules/Enrollment/Actions/CreateEnrollment.php');

        $this->assertMatchesRegularExpression(
            '/\$locked\s*=\s*Batch::whereKey\(\$batch->getKey\(\)\)->lockForUpdate\(\)/',
            $contents,
            'CreateEnrollment harus membaca ulang baris batch dengan kunci sebelum memeriksa kuota.',
        );

        $this->assertStringNotContainsString(
            '$batch->quota',
            $contents,
            'Kuota harus dibaca dari baris terkunci ($locked), bukan dari objek batch yang diterima.',
        );
    }

    private function read(string $relativePath): string
    {
        $path = dirname(__DIR__, 2).'/'.$relativePath;

        $this->assertFileExists($path, "Berkas bagian kritis {$relativePath} tidak ditemukan.");

        return (string) file_get_contents($path);
    }
}
