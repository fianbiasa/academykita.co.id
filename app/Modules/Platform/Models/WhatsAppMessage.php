<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Models;

use App\Modules\Platform\Enums\WhatsAppStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Jejak satu pesan WhatsApp keluar.
 *
 * Isi pesannya sengaja tidak disimpan: yang perlu ditelusuri staf adalah
 * apakah sesuatu terkirim, ke siapa, dan kapan — bukan bunyinya.
 *
 * @property string $to
 * @property WhatsAppStatus $status
 * @property string|null $purpose
 * @property string|null $provider_message_id
 * @property string|null $failure_reason
 * @property string|null $idempotency_key
 * @property CarbonInterface|null $delivered_at
 * @property CarbonInterface|null $created_at
 */
#[Fillable([
    'to', 'purpose', 'provider_message_id', 'status', 'failure_reason',
    'idempotency_key', 'related_type', 'related_id', 'delivered_at',
])]
class WhatsAppMessage extends Model
{
    /**
     * Ditetapkan eksplisit.
     *
     * Penebak Laravel mengubah WhatsAppMessage menjadi
     * `whats_app_messages` — "WhatsApp" terbaca sebagai dua kata.
     */
    protected $table = 'whatsapp_messages';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WhatsAppStatus::class,
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}
