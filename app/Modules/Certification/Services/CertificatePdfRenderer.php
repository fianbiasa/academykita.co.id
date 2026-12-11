<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Services;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use App\Modules\Platform\Enums\SupportedLocale;
use App\Modules\Shared\Services\QrCodeRenderer;
use App\Support\AlamatSitus;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;

/**
 * Membuat berkas PDF sebuah sertifikat.
 *
 * Tata letaknya sengaja netral — logo resolusi tinggi, tanda tangan, dan
 * rancangan resmi KITA belum tersedia. Yang pasti dan tidak boleh berubah
 * sudah dipenuhi: nomor, nama pemegang, skema, tanggal, masa berlaku, dan
 * QR menuju halaman verifikasi.
 */
class CertificatePdfRenderer
{
    public const DIRECTORY = 'sertifikat';

    /**
     * Tempat stempel dan tanda tangan direktur.
     *
     * Terpisah dari DIRECTORY, yang bertambah satu berkas setiap
     * sertifikat terbit: pembersihan arsip lama tidak boleh ikut
     * menghapus tanda tangan.
     */
    public const DIREKTORI_KOP = 'kop-sertifikat';

    public const BERKAS_TANDA_TANGAN = 'tanda-tangan.png';

    public const BERKAS_STEMPEL = 'stempel.png';

    /**
     * Jalur sebuah berkas kop, ada maupun tidak.
     *
     * Publik agar halaman pengaturan dapat menyimpan ke tempat yang
     * SAMA dengan yang dibaca pencetak. Dua tempat yang dirangkai
     * sendiri-sendiri akan berbeda suatu hari, dan gejalanya nihil —
     * sertifikat tetap terbit, hanya tanpa tanda tangan.
     */
    public static function jalurKop(string $nama): string
    {
        return storage_path('app/private/'.self::DIREKTORI_KOP.'/'.$nama);
    }

    public function __construct(
        private readonly QrCodeRenderer $qr,
        private readonly PrivateFileStorage $files,
    ) {}

    /**
     * Menghasilkan PDF, menyimpannya, dan mengembalikan path-nya.
     *
     * Berkasnya dinamai dari token verifikasi, bukan dari nomor sertifikat:
     * nomor resmi memuat garis miring, dan garis miring di dalam nama
     * berkas adalah pemisah direktori.
     */
    public function store(Certificate $certificate): string
    {
        return $this->files->putContents(
            self::DIRECTORY,
            $certificate->verification_token.'.pdf',
            $this->render($certificate),
        );
    }

    /**
     * Selalu dicetak dalam bahasa Indonesia, apa pun bahasa yang sedang
     * dipilih pembacanya.
     *
     * Sertifikat adalah dokumen resmi: jenis, penerbit, dan status yang
     * tercetak di lembarannya harus sama dengan yang tercatat saat ia
     * diterbitkan. Tanpa pagar ini, peserta yang kebetulan sedang membaca
     * situs dalam bahasa Inggris akan mengunduh sertifikat bertuliskan
     * "Competency Certificate" — lembaran yang tidak pernah diterbitkan
     * dalam bentuk itu, dan tidak cocok dengan halaman verifikasinya.
     *
     * Berlaku pada unduhan langsung maupun pada job antrean; yang kedua
     * memang sudah berjalan di locale bawaan, tetapi pagar ini tidak
     * bergantung pada kebetulan itu.
     */
    public function render(Certificate $certificate): string
    {
        $previous = app()->getLocale();
        app()->setLocale(SupportedLocale::default()->value);

        try {
            return $this->renderSheet($certificate);
        } finally {
            app()->setLocale($previous);
        }
    }

    private function renderSheet(Certificate $certificate): string
    {
        $this->siapkanDirektoriSementara();

        return Pdf::loadView('pdf.certificate', $this->viewData($certificate))
            ->setPaper('a4', 'portrait')
            ->output();
    }

    /**
     * Seluruh keterangan yang dicetak di sertifikat.
     *
     * Publik agar pengujian dapat memeriksa ISI yang masuk ke PDF. Isi
     * PDF sendiri terkompresi dan tidak terbaca tes, sehingga tanpa seam
     * ini satu-satunya yang dapat dipastikan adalah bahwa berkasnya
     * terbentuk — bukan bahwa nama, periode, dan kurikulumnya benar.
     *
     * @return array<string, mixed>
     */
    public function viewData(Certificate $certificate): array
    {
        $url = route('certificates.verify', ['token' => $certificate->verification_token]);

        return [
            'certificate' => $certificate,
            'verificationUrl' => $url,
            /*
             * Domain terdaftarnya, bukan host penyajinya: lembar yang
             * sudah dicetak menyebut `academykita.co.id`, dan lembar
             * berikutnya tidak boleh menyebut yang lain hanya karena
             * APP_URL berpindah ke `www.`.
             */
            'verificationHost' => AlamatSitus::domain(),
            'qr' => $this->qr->pngDataUri($url),
            'company' => [
                'name' => (string) setting('company.name', 'Kompetensi Indonesia Training Academy'),
                'legal_name' => (string) setting('company.legal_name', ''),
                'status' => (string) setting('company.operational_status', ''),
                'address' => (string) setting('contact.address', ''),
            ],
            ...$this->detailPelatihan($certificate),
            ...$this->penandaTangan($certificate),
        ];
    }

    /**
     * Keterangan pelatihan yang dicetak di sertifikat.
     *
     * Semuanya boleh kosong. Sertifikat kursus daring tidak punya batch,
     * dan skema yang baru dibuat belum tentu terisi durasinya — tetapi
     * sertifikatnya tetap harus tercetak. Yang tidak diketahui ditulis
     * sebagai tanda hubung, bukan dibiarkan menjadi baris kosong yang
     * membuat pemeriksa mengira berkasnya rusak.
     *
     * @return array<string, mixed>
     */
    private function detailPelatihan(Certificate $certificate): array
    {
        /*
         * Batch dijangkau lewat relasi Enrollment, bukan dengan
         * mengimpor modul Scheduling: Certification tidak boleh
         * bergantung padanya, dan ModuleBoundaryTest menjaga batas itu.
         */
        $enrollment = $this->pendaftaran($certificate);
        $batch = $enrollment === null ? null : $enrollment->batch;
        $scheme = $batch === null ? $certificate->scheme()->first() : $batch->scheme;

        $jam = $scheme === null ? 0 : (int) $scheme->duration_hours;
        $hari = $scheme === null ? 0 : (int) $scheme->duration_days;

        $durasi = match (true) {
            $jam > 0 => $jam.' Jam Pelajaran',
            $hari > 0 => $hari.' Hari',
            default => '-',
        };

        return [
            'participantNumber' => $enrollment === null ? null : $enrollment->registration_number,
            'schemeNameEn' => $scheme === null ? null : $scheme->name_en,
            'period' => $batch === null
                ? '-'
                : $this->rentangTanggal($batch->start_date, $batch->end_date),
            'duration' => $durasi,
            'venue' => $batch === null ? '-' : ($batch->location_name ?: '-'),
            'units' => $this->kurikulum($scheme),
        ];
    }

    /**
     * Pendaftaran pelatihan di balik sertifikat ini, bila ada.
     *
     * Tipenya dinyatakan nullable di sini karena memang bisa kosong:
     * sertifikat kursus daring tidak terikat pendaftaran pelatihan.
     * Properti relasinya sendiri dibaca analisa statis sebagai objek yang
     * selalu ada, sehingga rantai ?-> di pemanggilnya akan dikira sia-sia
     * — padahal justru itu yang menahan galat fatal di produksi.
     */
    private function pendaftaran(Certificate $certificate): ?Enrollment
    {
        return $certificate->enrollment()->with('batch.scheme')->first();
    }

    /**
     * Daftar unit kurikulum, berpasangan Indonesia–Inggris.
     *
     * Pasangannya dicocokkan menurut urutan, bukan menurut isi: staf
     * mengisi kedua daftar berdampingan di satu formulir. Baris Inggris
     * yang belum ada dibiarkan kosong — satu sisi yang tertinggal tidak
     * boleh menghilangkan sisi lainnya dari lampiran.
     *
     * @return list<array{id: string, en: ?string}>
     */
    private function kurikulum(?TrainingScheme $scheme): array
    {
        $id = $this->barisTerisi($scheme === null ? null : $scheme->learning_outcomes);
        $en = $this->barisTerisi($scheme === null ? null : $scheme->learning_outcomes_en);

        return array_map(
            fn (string $baris, int $i): array => [
                'id' => $baris,
                'en' => $en[$i] ?? null,
            ],
            $id,
            array_keys($id),
        );
    }

    /**
     * @param  array<int, string>|null  $baris
     * @return list<string>
     */
    private function barisTerisi(?array $baris): array
    {
        return array_values(array_filter(
            $baris ?? [],
            fn (string $satu): bool => trim($satu) !== '',
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function penandaTangan(Certificate $certificate): array
    {
        return [
            'signedPlace' => (string) setting('certificate.signed_place', 'Yogyakarta'),
            'signedDate' => $certificate->issued_at->translatedFormat('j F Y'),
            'signatoryName' => (string) setting('certificate.signatory_name', ''),
            'signatoryRole' => (string) setting('certificate.signatory_role', 'Direktur'),
            'signatoryRoleEn' => (string) setting('certificate.signatory_role_en', 'Executive Director'),
            /*
             * Tanda tangan dan stempel hanya dibubuhkan bila berkasnya
             * benar-benar ada. Tanpa pemeriksaan ini, pemasangan yang
             * belum menyalin gambarnya menghasilkan PDF bertanda silang
             * — dan sertifikat resmi bergambar rusak lebih buruk
             * daripada sertifikat tanpa tanda tangan.
             */
            /*
             * Jalurnya dikirim dari sini, bukan dirangkai di templat:
             * keduanya tinggal di penyimpanan privat, BUKAN di repositori
             * maupun di public/. Tanda tangan direktur dan stempel
             * perusahaan yang ikut tersalin ke setiap clone — atau yang
             * dapat diunduh siapa saja yang menebak alamatnya — adalah
             * bahan pemalsuan dokumen.
             *
             * Keduanya opsional. Pemasangan yang belum menyalin
             * berkasnya tetap menghasilkan sertifikat yang utuh, bukan
             * PDF bergambar rusak.
             */
            'signaturePath' => $this->berkasTandaTangan(self::BERKAS_TANDA_TANGAN),
            'stampPath' => $this->berkasTandaTangan(self::BERKAS_STEMPEL),
        ];
    }

    /**
     * Memastikan direktori sementara dompdf benar-benar ada.
     *
     * Jalurnya datang dari config/dompdf.php — harus di sana, bukan
     * lewat setOption(), karena dompdf membangun kanvasnya di dalam
     * konstruktor dan opsi yang disetel sesudahnya tidak pernah sampai.
     * Yang tidak dapat dilakukan berkas config adalah membuat
     * direktorinya; itu tugas baris ini. Tanpanya tempnam() gagal dan
     * sertifikat berakhir 500.
     */
    private function siapkanDirektoriSementara(): void
    {
        $jalur = (string) config('dompdf.options.temp_dir');

        if ($jalur !== '' && ! is_dir($jalur)) {
            mkdir($jalur, 0775, true);
        }
    }

    /**
     * Folder TERSENDIRI, bukan tempat PDF sertifikat disimpan.
     *
     * Keduanya sempat berbagi app/private/sertifikat, dan itu jebakan:
     * folder itu diisi satu berkas PDF per sertifikat terbit, sehingga
     * pembersihan berkas lama suatu hari akan ikut menghapus tanda
     * tangan direktur — dan sertifikat berikutnya tercetak tanpa tanda
     * tangan tanpa satu pun gejala.
     */
    private function berkasTandaTangan(string $nama): ?string
    {
        $jalur = self::jalurKop($nama);

        return is_file($jalur) ? $jalur : null;
    }

    private function rentangTanggal(CarbonInterface $mulai, CarbonInterface $selesai): string
    {
        if ($mulai->isSameDay($selesai)) {
            return $mulai->translatedFormat('j F Y');
        }

        // Bulan yang sama tidak perlu disebut dua kali: "23 – 25 November 2026".
        if ($mulai->isSameMonth($selesai) && $mulai->isSameYear($selesai)) {
            return $mulai->translatedFormat('j').' – '.$selesai->translatedFormat('j F Y');
        }

        return $mulai->translatedFormat('j F Y').' – '.$selesai->translatedFormat('j F Y');
    }

    public function downloadName(Certificate $certificate): string
    {
        $slug = str_replace(['/', '\\', ' '], '-', $certificate->certificate_number);

        return "Sertifikat-{$slug}.pdf";
    }
}
