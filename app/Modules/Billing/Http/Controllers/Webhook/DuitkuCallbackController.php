<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Http\Controllers\Webhook;

use App\Modules\Billing\Actions\RecordGatewayCallback;
use App\Modules\Billing\Enums\CallbackStatus;
use App\Modules\Billing\Enums\PaymentProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Callback server-to-server dari Duitku.
 *
 * Duitku mengirimnya sebagai `application/x-www-form-urlencoded` dan
 * mengulanginya bila tidak dijawab 2xx. Karena itu jawaban 2xx diberikan
 * untuk setiap callback yang sudah kita pahami — termasuk yang duplikat
 * dan yang nominalnya tidak cocok — agar pengulangan berhenti. Keduanya
 * tercatat di `payment_callbacks` untuk diperiksa staf.
 *
 * Hanya tanda tangan yang tidak sah yang dijawab 403: callback Duitku yang
 * sebenarnya tidak akan pernah jatuh ke sana.
 */
class DuitkuCallbackController
{
    public function __invoke(Request $request, RecordGatewayCallback $callbacks): JsonResponse
    {
        /** @var array<string, mixed> $payload */
        $payload = $request->all();

        $status = $callbacks->handle(PaymentProvider::Duitku, $payload, $request->ip());

        return response()->json(
            ['status' => $status->value],
            $status === CallbackStatus::RejectedInvalid ? 403 : 200,
        );
    }
}
