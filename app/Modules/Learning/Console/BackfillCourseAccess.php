<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Console;

use App\Modules\Learning\Actions\GrantCourseAccess;
use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Models\Course;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menyusulkan akses kelas yang tidak pernah terbuka.
 *
 * Akses hanya pernah dibuka pada detik pendaftaran diverifikasi. Setiap
 * kelas yang dibuat atau diterbitkan setelah pesertanya melewati titik
 * itu karena itu tidak pernah sampai ke siapa pun, dan tidak ada apa
 * pun di aplikasi yang menengok ke belakang. Perintah ini yang
 * menengoknya.
 *
 * Dijalankan manual, bukan dijadwalkan: ia memperbaiki keadaan yang
 * lahir dari urutan kerja staf, bukan dari berjalannya waktu. Sejak
 * penyimpanan kelas terbit ikut memanggil GrantCourseAccessForCourse,
 * keadaan itu tidak lahir lagi dengan sendirinya — yang tersisa
 * hanyalah data yang sudah terlanjur.
 *
 * Aman diulang: akses yang sudah ada tidak pernah disentuh, sehingga
 * progres belajar peserta tidak tergeser.
 */
class BackfillCourseAccess extends Command
{
    protected $signature = 'learning:backfill-course-access
                            {--kelas= : Batasi pada satu kelas, berdasarkan id atau slug}
                            {--dry-run : Tampilkan yang akan dibuka tanpa membukanya}';

    protected $description = 'Membuka akses kelas terbit bagi peserta skemanya yang sudah terdaftar';

    public function handle(GrantCourseAccess $grant): int
    {
        $courses = $this->kelasTerpilih();

        if ($courses->isEmpty()) {
            $this->warn('Tidak ada kelas terbit bertipe "Hanya peserta terdaftar" yang tertaut ke skema.');

            return self::SUCCESS;
        }

        $kering = (bool) $this->option('dry-run');
        $total = 0;

        foreach ($courses as $course) {
            $jumlah = $kering
                ? $this->hitungTanpaMembuka($grant, $course)
                : $grant->forCourse($course);

            $total += $jumlah;

            $this->line(sprintf(
                '  %-45s %s',
                mb_strimwidth($course->title, 0, 45, '…'),
                $jumlah === 0
                    ? 'tidak ada yang baru'
                    : $jumlah.' akses'.($kering ? ' akan dibuka' : ' dibuka'),
            ));
        }

        $this->newLine();
        $this->info($kering
            ? "Mode kering: {$total} akses akan dibuka. Jalankan tanpa --dry-run untuk benar-benar membukanya."
            : "Selesai. {$total} akses kelas dibuka.");

        return self::SUCCESS;
    }

    /**
     * Kelas yang berhak dibagikan: terbit, tertaut skema, dan bertipe
     * "hanya peserta terdaftar".
     *
     * Disaring di sini juga, bukan hanya di dalam forCourse(), supaya
     * laporan di layar tidak dipenuhi baris "tidak ada yang baru" dari
     * kelas yang memang tidak pernah menjadi urusan perintah ini.
     *
     * @return Collection<int, Course>
     */
    private function kelasTerpilih(): Collection
    {
        $query = Course::query()
            ->where('is_published', true)
            ->whereNotNull('training_scheme_id')
            ->where('access_type', CourseAccessType::EnrolledOnly->value);

        $pilihan = $this->option('kelas');

        if ($pilihan !== null) {
            $query->where(fn ($q) => $q->where('id', $pilihan)->orWhere('slug', $pilihan));
        }

        return $query->orderBy('id')->get();
    }

    /**
     * Berapa akses yang AKAN dibuka, tanpa membukanya.
     *
     * Yang dijalankan tetap forCourse() yang sesungguhnya, di dalam
     * transaksi yang selalu digulung balik. Menghitungnya lewat query
     * tersendiri akan berbeda diam-diam begitu salah satu dari keduanya
     * diubah, dan angka yang ditampilkan berhenti menggambarkan apa yang
     * benar-benar akan terjadi.
     */
    private function hitungTanpaMembuka(GrantCourseAccess $grant, Course $course): int
    {
        DB::beginTransaction();

        try {
            return $grant->forCourse($course);
        } finally {
            DB::rollBack();
        }
    }
}
