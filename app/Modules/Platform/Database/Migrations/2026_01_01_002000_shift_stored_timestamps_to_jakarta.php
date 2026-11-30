<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menggeser cap waktu yang terlanjur tersimpan sebagai UTC ke WIB.
 *
 * Aplikasi berpindah dari `app.timezone = UTC` ke `Asia/Jakarta`. Sejak
 * itu `now()` mengembalikan waktu Jakarta, sedangkan baris yang sudah
 * ada ditulis dalam UTC — tanpa penggeseran ini, seluruh riwayat tampil
 * tujuh jam lebih awal, dan perbandingan seperti `expires_at < now()`
 * menutup tagihan yang sebenarnya belum lewat.
 *
 * TIDAK semua kolom digeser. Ada dua jenis waktu di basis data ini:
 *
 * 1. **Cap waktu mesin** — lahir dari now(), benar-benar UTC. Inilah yang
 *    digeser: created_at, checked_in_at, paid_at, dan sebagainya.
 *
 * 2. **Jam dinding** — diketik manusia lewat kolom `date`/`datetime-local`
 *    yang tidak membawa zona waktu sama sekali. Staf yang mengetik "09:00"
 *    memaksudkan pukul sembilan pagi di Yogyakarta, dan nilainya tersimpan
 *    apa adanya. Menggesernya justru merusak: jadwal yang benar berubah
 *    menjadi pukul 16:00.
 *
 * Daftar pengecualian di bawah berisi jenis kedua. Pendekatannya sengaja
 * dibalik — geser semua, kecuali yang terdaftar — supaya kolom yang
 * terlewat tetap tergeser dengan benar, bukan diam-diam tertinggal.
 */
return new class extends Migration
{
    private const HOURS = 7;

    /**
     * Kolom jam dinding: diketik manusia, bukan hasil now().
     *
     * @var array<string, list<string>>
     */
    private const WALL_CLOCK = [
        'assessments' => ['scheduled_at', 'conducted_at', 'recommended_at'],
        'batches' => ['registration_opens_at', 'registration_closes_at'],
        'events' => ['starts_at', 'ends_at', 'registration_closes_at'],
        'payment_proofs' => ['transferred_at'],
        'posts' => ['published_at'],
    ];

    public function up(): void
    {
        $this->shift(self::HOURS);
    }

    public function down(): void
    {
        $this->shift(-self::HOURS);
    }

    private function shift(int $hours): void
    {
        foreach ($this->machineTimestampColumns() as $table => $columns) {
            foreach ($columns as $column) {
                DB::statement($this->sql($table, $column, $hours));
            }
        }
    }

    /**
     * Setiap kolom datetime/timestamp kecuali yang terdaftar sebagai jam
     * dinding. Dibaca dari skema, bukan ditulis tangan: daftar tangan akan
     * ketinggalan setiap kali ada tabel baru.
     *
     * Nama yang bukan identifier polos dilewati. Seluruhnya berasal dari
     * skema dan tidak mungkin berisi apa pun selain itu, tetapi nama-nama
     * ini disusun menjadi SQL mentah di bawah — satu-satunya tempat di
     * aplikasi ini yang melakukannya — dan penjagaannya ditulis di sini
     * agar tidak bergantung pada asumsi itu.
     *
     * @return array<string, list<string>>
     */
    private function machineTimestampColumns(): array
    {
        $found = [];

        foreach (Schema::getTableListing() as $table) {
            // Beberapa driver mengembalikan nama berawalan, misal "main.users".
            $name = str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;

            if (! $this->isPlainIdentifier($name)) {
                continue;
            }

            $excluded = self::WALL_CLOCK[$name] ?? [];

            foreach (Schema::getColumns($name) as $column) {
                $type = strtolower($column['type_name']);

                if (! str_contains($type, 'datetime') && ! str_contains($type, 'timestamp')) {
                    continue;
                }

                if (in_array($column['name'], $excluded, true) || ! $this->isPlainIdentifier($column['name'])) {
                    continue;
                }

                $found[$name][] = $column['name'];
            }
        }

        return $found;
    }

    private function isPlainIdentifier(string $name): bool
    {
        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) === 1;
    }

    /**
     * Penambahan jam ditulis per dialek.
     *
     * Penggeseran kalender tidak punya padanan yang sama di SQLite dan
     * MariaDB, dan ini satu-satunya tempat di aplikasi yang memang harus
     * membedakannya — sekali jalan, saat migrasi.
     */
    private function sql(string $table, string $column, int $hours): string
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return sprintf(
                'update "%s" set "%s" = datetime("%s", \'%+d hours\') where "%s" is not null',
                $table,
                $column,
                $column,
                $hours,
                $column,
            );
        }

        return sprintf(
            'update `%s` set `%s` = date_add(`%s`, interval %d hour) where `%s` is not null',
            $table,
            $column,
            $column,
            $hours,
            $column,
        );
    }
};
