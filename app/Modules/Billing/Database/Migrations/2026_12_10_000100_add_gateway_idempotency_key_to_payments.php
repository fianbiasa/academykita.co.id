<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kunci idempotensi penerbitan tagihan di payment gateway.
 *
 * Permintaan penerbitan yang terputus — timeout, koneksi putus — tidak
 * meninggalkan jejak apa pun di pihak kita: kita tidak tahu apakah
 * gateway sempat membuat tagihannya. Mengulanginya tanpa penanda berarti
 * satu pesanan berakhir dengan dua tagihan, dan pada QRIS tiap tagihan
 * menahan satu kode unik pada nominal yang sama sampai dua jam ke depan.
 *
 * Kuncinya disimpan SEBELUM permintaan dikirim, lalu dipakai ulang pada
 * percobaan berikutnya sampai tagihannya benar-benar ada. Gateway
 * mengembalikan tagihan yang terlanjur dibuatnya, bukan membuat yang
 * kedua.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('gateway_idempotency_key', 80)->nullable()->after('gateway_reference');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn('gateway_idempotency_key');
        });
    }
};
