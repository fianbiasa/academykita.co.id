<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Architecture;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Melarang nama tabel dan indeks melebihi batas MariaDB.
 *
 * MariaDB dan MySQL membatasi pengenal pada 64 huruf; SQLite tidak punya
 * batas sama sekali. Nama indeks yang dirakit Laravel dari nama tabel
 * ditambah seluruh nama kolomnya mudah melewatinya — dan ketika itu
 * terjadi, migrasinya lolos di mesin pengembang lalu MENGGAGALKAN DEPLOY
 * di tengah jalan, meninggalkan sebagian tabel sudah terbentuk.
 *
 * Tes ini lahir dari kejadian nyata: `$table->morphs('commissionable')`
 * pada `affiliate_commission_rates` menghasilkan nama sepanjang 70 huruf.
 * Deploy berhenti setelah tiga tabel terlanjur dibuat, dan situsnya
 * tertahan di mode pemeliharaan sampai migrasinya diperbaiki.
 *
 * Diperiksa pada skema yang SUDAH terbentuk, bukan pada teks berkas
 * migrasinya: nama indeks bawaan tidak tertulis di mana pun, ia dirakit
 * Laravel saat migrasi berjalan.
 */
class IdentifierLengthGuardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Batas pengenal MariaDB dan MySQL.
     */
    private const MAX = 64;

    #[Test]
    public function tidak_ada_nama_indeks_melebihi_batas_mariadb(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName(), 'Tes ini menyusun daftarnya dari sqlite_master.');

        $terlalu_panjang = collect(DB::select(
            "select name, tbl_name from sqlite_master where type in ('index', 'table') and name not like 'sqlite_%'",
        ))
            ->filter(fn (object $row): bool => mb_strlen($row->name) > self::MAX)
            ->map(fn (object $row): string => sprintf('%s (%d huruf, tabel %s)', $row->name, mb_strlen($row->name), $row->tbl_name))
            ->values()
            ->all();

        $this->assertSame([], $terlalu_panjang, sprintf(
            "Pengenal berikut melebihi batas %d huruf MariaDB dan akan menggagalkan migrasi di produksi:\n- %s\n"
            ."Beri nama indeksnya sendiri, misalnya \$table->morphs('x', 'nama_pendek_idx').",
            self::MAX,
            implode("\n- ", $terlalu_panjang),
        ));
    }
}
