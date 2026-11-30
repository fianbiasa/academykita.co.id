<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Console\Commands;

use App\Modules\Platform\Contracts\MediaStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus gambar editor yang tidak dirujuk isi mana pun.
 *
 * Editor kaya mengunggah gambarnya begitu dipilih, sebelum formulirnya
 * disimpan. Staf yang menyisipkan gambar lalu menghapusnya kembali — atau
 * menutup formulirnya tanpa menyimpan — meninggalkan berkas di disk publik
 * yang tidak akan pernah dirujuk siapa pun. Tanpa pembersih ini, satu-
 * satunya arah ukuran direktori itu adalah bertambah.
 *
 * Berjalan sebagai perintah Artisan, bukan job seperti pekerjaan terjadwal
 * lain. Dua alasannya: perintah ini MENGHAPUS berkas, jadi operator harus
 * bisa melihat dulu apa yang akan hilang (--dry-run); dan alasan di balik
 * kebiasaan memakai job — agar penjadwal tidak tertahan layanan luar yang
 * lambat — tidak berlaku di sini karena yang disentuh hanya disk dan basis
 * data sendiri. Penjadwalnya tetap aman karena dijalankan di latar
 * (runInBackground) di routes/console.php.
 */
class PurgeOrphanedEditorImages extends Command
{
    protected $signature = 'editor:purge-images
                            {--dry-run : Tampilkan berkas yang akan dihapus tanpa menghapusnya}
                            {--grace=24 : Jangan sentuh berkas yang usianya kurang dari sekian jam}';

    protected $description = 'Menghapus gambar unggahan editor yang tidak dirujuk isi mana pun';

    /**
     * Kolom yang isinya ditulis lewat editor kaya.
     *
     * PENTING: setiap kali sebuah kolom baru memakai <RichTextField> di
     * sisi klien, kolom itu WAJIB didaftarkan di sini. Kolom yang
     * terlewat membuat perintah ini menganggap gambarnya tidak terpakai
     * lalu menghapusnya — dan halaman yang memuatnya rusak tanpa ada yang
     * tahu sebabnya. Tes PurgeOrphanedEditorImagesTest menjaga daftar ini
     * tetap selengkap jumlah editor di antarmuka.
     *
     * Dibaca lewat query builder, bukan Eloquent, agar baris yang
     * terhapus lunak ikut terbaca: baris itu masih dapat dipulihkan,
     * sehingga gambarnya belum boleh dianggap yatim.
     *
     * @var list<array{string, string}>
     */
    private const HTML_COLUMNS = [
        ['posts', 'content'],
        ['pages', 'content'],
        ['lessons', 'content'],
        ['courses', 'description'],
        ['events', 'description'],
        ['training_schemes', 'description'],
    ];

    private const DIRECTORY = 'editor';

    public function handle(MediaStorage $storage): int
    {
        $grace = max(0, (int) $this->option('grace'));
        $dryRun = (bool) $this->option('dry-run');

        $disk = Storage::disk('public');

        if (! $disk->directoryExists(self::DIRECTORY)) {
            $this->info('Belum ada direktori unggahan editor. Tidak ada yang dibersihkan.');

            return self::SUCCESS;
        }

        $referenced = $this->referencedFileNames();

        /*
         * Berkas yang baru saja diunggah dilewati. Staf dapat membuka
         * formulir, menyisipkan gambar, lalu menyusun tulisannya selama
         * berjam-jam sebelum menekan Simpan — selama itu berkasnya sudah
         * ada di disk tetapi belum dirujuk baris mana pun.
         */
        $cutoff = now()->subHours($grace)->getTimestamp();

        $orphans = [];
        $skipped = 0;

        foreach ($disk->files(self::DIRECTORY) as $path) {
            if (isset($referenced[basename($path)])) {
                continue;
            }

            if ($disk->lastModified($path) > $cutoff) {
                $skipped++;

                continue;
            }

            $orphans[] = $path;
        }

        return $this->report($storage, $orphans, $skipped, $grace, $dryRun);
    }

    /**
     * Nama berkas yang dirujuk salah satu kolom HTML.
     *
     * Yang dicocokkan nama berkasnya, bukan alamat lengkapnya. Nama itu
     * 40 huruf acak sehingga tidak mungkin bertabrakan, dan pencocokan
     * sesempit itu tetap mengenali rujukan lama yang terlanjur tersimpan
     * sebagai URL mutlak lengkap dengan nama domainnya.
     *
     * @return array<string, true>
     */
    private function referencedFileNames(): array
    {
        $referenced = [];

        foreach (self::HTML_COLUMNS as [$table, $column]) {
            DB::table($table)
                ->select($column)
                ->whereNotNull($column)
                ->orderBy('id')
                ->chunk(200, function ($rows) use (&$referenced, $column): void {
                    foreach ($rows as $row) {
                        preg_match_all(
                            '#'.self::DIRECTORY.'/([A-Za-z0-9]+\.[A-Za-z0-9]+)#',
                            (string) $row->{$column},
                            $matches,
                        );

                        foreach ($matches[1] as $name) {
                            $referenced[$name] = true;
                        }
                    }
                });
        }

        return $referenced;
    }

    /**
     * @param  list<string>  $orphans
     */
    private function report(
        MediaStorage $storage,
        array $orphans,
        int $skipped,
        int $grace,
        bool $dryRun,
    ): int {
        if ($skipped > 0) {
            $this->line("{$skipped} berkas dilewati karena usianya belum {$grace} jam.");
        }

        if ($orphans === []) {
            $this->info('Tidak ada gambar yatim.');

            return self::SUCCESS;
        }

        foreach ($orphans as $path) {
            $this->line(($dryRun ? '[uji] ' : '').$path);
        }

        if ($dryRun) {
            $this->warn(count($orphans).' berkas AKAN dihapus. Jalankan tanpa --dry-run untuk menghapusnya.');

            return self::SUCCESS;
        }

        foreach ($orphans as $path) {
            $storage->delete($path);
        }

        /*
         * Dicatat pada tingkat warning, bukan info. Produksi berjalan
         * dengan LOG_LEVEL=warning, sehingga info tidak pernah tertulis —
         * dan penghapusan berkas adalah hal yang harus ada jejaknya saat
         * seseorang bertanya ke mana perginya sebuah gambar.
         */
        Log::warning('Gambar editor yatim dihapus.', [
            'jumlah' => count($orphans),
            'berkas' => $orphans,
        ]);

        $this->info(count($orphans).' berkas dihapus.');

        return self::SUCCESS;
    }
}
