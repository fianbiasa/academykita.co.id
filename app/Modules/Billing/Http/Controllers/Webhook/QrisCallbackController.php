<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Http\Controllers\Webhook;

use App\Modules\Billing\Actions\RecordQrisCallback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Webhook server-to-server dari QRIS Gateway.
 *
 * Jawabannya menentukan apakah gateway mengulang kirim: 2xx menghentikan
 * pengulangan, 4xx selain 429 dianggap penolakan dan juga tidak diulang,
 * dan 5xx atau timeout memicu percobaan lagi setelah 1, 5, lalu 30 menit.
 *
 * Karena itu semua webhook yang sudah kita PAHAMI dijawab 2xx — termasuk
 * yang duplikat, yang nominalnya tidak cocok, dan yang tagihannya tidak
 * dikenali — agar pengulangannya berhenti; seluruhnya tetap tercatat di
 * `payment_callbacks` untuk diperiksa staf. Hanya tanda tangan yang tidak
 * sah yang dijawab 401.
 */
class QrisCallbackController
{
    public function __invoke(Request $request, RecordQrisCallback $callbacks): JsonResponse
    {
        /*
         * Badan MENTAH, bukan $request->all(). Tanda tangannya dihitung
         * dari byte yang dikirim gateway; menyusun ulang JSON dari array
         * hasil decode mengubah urutan kunci dan escaping, sehingga
         * tanda tangan yang sah pun tidak akan pernah cocok.
         */
        ['status' => $status, 'signatureValid' => $isValid] = $callbacks->handle(
            rawBody: $request->getContent(),
            signature: $request->header('X-Webhook-Signature'),
            timestamp: $request->header('X-Webhook-Timestamp'),
            event: $request->header('X-Event'),
            ipAddress: $request->ip(),
        );

        return response()->json(['status' => $status->value], $isValid ? 200 : 401);
    }
}
