<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\Kirim;

use App\Modules\Platform\Contracts\ConversionTracker;
use Illuminate\Support\Facades\Log;

/**
 * Pelaporan konversi lewat /v1/conversions.
 *
 * Sumber: https://panduan.kirim.id/email/laporan/pelacakan-konversi
 *         https://panduan.kirim.id/email/developer/kontak-audiens-api
 *
 * Yang dilacak adalah kampanye pemasaran KITA, BUKAN email aplikasi ini.
 * Email operasional kita dikirim sebagai `transactional`, yang menurut
 * dokumentasi kirim.id sengaja tidak dilacak sama sekali — tautannya tidak
 * ditulis ulang dan event `click` tidak pernah muncul. Jadi pelaporan ini
 * menghubungkan pendapatan ke email kampanye yang dikirim dari panel
 * kirim.id, bukan ke notifikasi pendaftaran atau tagihan kita.
 *
 * Atribusinya dicocokkan kirim.id ke klik terakhir pembeli dalam 7 hari.
 * Konversi yang tidak cocok dijawab `unattributed` dan tidak disimpan —
 * bukan kesalahan, jadi tidak perlu diulang.
 */
class KirimConversionTracker implements ConversionTracker
{
    /**
     * Skrip yang dipasang di seluruh halaman situs. `data-key` diambil dari
     * kirim.id → Pengaturan → Pelacakan Konversi.
     */
    public const SCRIPT_URL = 'https://app.kirim.id/js/kirim.js';

    public const KEY_SETTING = 'integration.kirim.tracking_key';

    public const DOMAIN_SETTING = 'integration.kirim.tracking_domain';

    /**
     * Batas atas nominal menurut dokumentasi API.
     */
    public const MAX_AMOUNT = 10_000_000_000;

    public function __construct(private readonly KirimClient $client) {}

    public function isConfigured(): bool
    {
        return $this->client->isConfigured();
    }

    public function record(
        int $amount,
        ?string $email = null,
        ?string $orderId = null,
        ?string $messageId = null,
    ): ?array {
        if ($email === null && $messageId === null) {
            return null;
        }

        if ($amount < 0 || $amount > self::MAX_AMOUNT) {
            Log::warning('Konversi tidak dilaporkan: nominal di luar batas kirim.id.', [
                'amount' => $amount,
                'order_id' => $orderId,
            ]);

            return null;
        }

        /*
         * `occurred_at` sengaja tidak dikirim. Dokumentasi menolak tanggal
         * di masa depan, sementara waktu pelunasan kita hanya berselisih
         * detik dari saat job berjalan — selisih jam antara server kita dan
         * kirim.id sudah cukup untuk membuat permintaan ditolak. Tanpa
         * kolom itu, kirim.id memakai waktu penerimaannya sendiri.
         */
        $payload = array_filter([
            'amount' => $amount,
            'email' => $email,
            'message_id' => $messageId,
            'order_id' => $orderId,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        return $this->client->post('/conversions', $payload);
    }
}
