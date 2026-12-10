<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Admin;

use App\Modules\Billing\Exceptions\QrisRequestFailed;
use App\Modules\Billing\Services\Qris\QrisClient;
use Illuminate\Http\JsonResponse;

/**
 * Kesiapan gateway QRIS untuk halaman Pengaturan Integrasi.
 *
 * Tinggal di composition root, bukan di dalam modul Platform yang
 * memiliki halaman itu: gateway-nya milik Billing, dan Platform tidak
 * boleh bergantung padanya. Lihat dokumentasi/ARSITEKTUR.md §3.
 *
 * Menjawab pertanyaan yang sebenarnya ditanyakan Owner — "kalau peserta
 * membayar sekarang, apakah akan tercatat?" — yang tidak terjawab oleh
 * sekadar kunci API yang tersimpan. Penjadwal yang mati atau sesi GoPay
 * Merchant yang perlu login ulang membuat tagihan tetap terbit tetapi
 * tidak pernah dicocokkan.
 */
class KesehatanQrisController
{
    public function __invoke(QrisClient $client): JsonResponse
    {
        try {
            $health = $client->health();
        } catch (QrisRequestFailed $exception) {
            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
                'checks' => [],
            ]);
        }

        return response()->json([
            'ok' => $health['ok'],
            'message' => $health['ok']
                ? 'Gateway QRIS siap memproses pembayaran.'
                : 'Gateway QRIS melaporkan ada yang perlu diperiksa.',
            'checks' => $health['checks'],
        ]);
    }
}
