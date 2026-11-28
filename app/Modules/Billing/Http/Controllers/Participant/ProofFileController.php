<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Http\Controllers\Participant;

use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Platform\Contracts\PrivateFileStorage;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Penyajian bukti transfer. Hanya pengunggahnya dan staf lembaga.
 */
class ProofFileController
{
    public function __construct(private readonly PrivateFileStorage $storage) {}

    public function __invoke(Request $request, PaymentProof $proof): StreamedResponse
    {
        $user = $request->user();
        $isOwner = $proof->payment->user_id === $user->id;
        $isStaff = $user->hasRole(UserRole::Owner, UserRole::Staff);

        abort_unless($isOwner || $isStaff, 403);
        abort_unless($this->storage->exists($proof->file_path), 404);

        return $this->storage->stream($proof->file_path, $proof->original_name);
    }
}
