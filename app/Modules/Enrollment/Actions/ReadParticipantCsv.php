<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Actions;

use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Membaca daftar peserta dari berkas CSV.
 *
 * Dua hal yang selalu menjadi sumber keluhan ditangani di sini:
 *
 * 1. Excel versi Indonesia menyimpan CSV dengan pemisah titik koma, bukan
 *    koma. Pemisahnya dideteksi dari baris judul alih-alih dipaksakan.
 * 2. Excel juga menambahkan BOM di awal berkas, yang membuat nama kolom
 *    pertama tidak pernah cocok dan seluruh berkas terbaca kosong.
 */
class ReadParticipantCsv
{
    /**
     * Padanan nama kolom. Staf menulis judul dalam bahasa Indonesia; nama
     * Inggris tetap diterima agar berkas dari sistem lain tidak perlu
     * disunting dulu.
     *
     * @var array<string, string>
     */
    private const COLUMNS = [
        'nama' => 'name',
        'name' => 'name',
        'email' => 'email',
        'surel' => 'email',
        'telepon' => 'phone',
        'telp' => 'phone',
        'hp' => 'phone',
        'phone' => 'phone',
        'perusahaan' => 'company_name',
        'instansi' => 'company_name',
        'company' => 'company_name',
        'catatan' => 'notes',
        'notes' => 'notes',
    ];

    public const MAX_ROWS = 500;

    /**
     * @return list<array<string, string>>
     *
     * @throws RuntimeException
     */
    public function handle(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            throw new RuntimeException('Berkas CSV tidak dapat dibaca.');
        }

        try {
            $header = $this->readHeader($handle);
            $rows = [];

            while (($values = fgetcsv($handle, 0, $header['delimiter'], '"', '\\')) !== false) {
                // Baris kosong di akhir berkas adalah hal biasa; melaporkannya
                // sebagai kegagalan hanya membingungkan staf.
                if ($values === [null] || $this->isBlank($values)) {
                    continue;
                }

                if (count($rows) >= self::MAX_ROWS) {
                    throw new RuntimeException(
                        'Berkas memuat lebih dari '.self::MAX_ROWS.' baris. Pecah menjadi beberapa berkas.',
                    );
                }

                $rows[] = $this->mapRow($header['columns'], $values);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     * @return array{delimiter: string, columns: array<int, string>}
     *
     * @throws RuntimeException
     */
    private function readHeader($handle): array
    {
        $line = fgets($handle);

        if ($line === false) {
            throw new RuntimeException('Berkas CSV kosong.');
        }

        // BOM UTF-8 membuat judul kolom pertama tidak pernah cocok.
        $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;

        $delimiter = substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
        $headings = str_getcsv(trim($line), $delimiter, '"', '\\');

        $columns = [];

        foreach ($headings as $position => $heading) {
            $key = mb_strtolower(trim((string) $heading));

            if (isset(self::COLUMNS[$key])) {
                $columns[$position] = self::COLUMNS[$key];
            }
        }

        if (! in_array('name', $columns, true) || ! in_array('email', $columns, true)) {
            throw new RuntimeException(
                'Berkas CSV harus memuat kolom "nama" dan "email" pada baris pertama.',
            );
        }

        return ['delimiter' => $delimiter, 'columns' => $columns];
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, string|null>  $values
     * @return array<string, string>
     */
    private function mapRow(array $columns, array $values): array
    {
        $row = [];

        foreach ($columns as $position => $field) {
            $row[$field] = trim((string) ($values[$position] ?? ''));
        }

        return $row;
    }

    /**
     * @param  array<int, string|null>  $values
     */
    private function isBlank(array $values): bool
    {
        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
