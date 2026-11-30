<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\ActivityRecorder;
use App\Modules\Platform\Models\ActivityLog;
use App\Modules\Shared\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Throwable;

class DatabaseActivityRecorder implements ActivityRecorder
{
    /**
     * Kunci yang tidak pernah boleh masuk ke jejak audit, berapa pun
     * dalamnya. Jejak audit dibaca lebih banyak orang daripada tabel
     * aslinya, dan sebagian isinya diekspor ke luar aplikasi.
     *
     * @var list<string>
     */
    private const FORBIDDEN = [
        'password', 'password_confirmation', 'token', 'secret', 'api_key',
        'apikey', 'signature', 'nik', 'two_factor_secret',
        'two_factor_recovery_codes', 'remember_token',
    ];

    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(
        string $action,
        ?Model $subject = null,
        ?string $description = null,
        array $properties = [],
    ): void {
        /*
         * Kegagalan pencatatan TIDAK boleh menggagalkan tindakan yang
         * sedang dicatat. Staf yang menekan "Setujui" tidak pantas melihat
         * galat 500 hanya karena jejak auditnya gagal ditulis — uangnya
         * sudah terverifikasi, dan itu yang penting. Kegagalannya tetap
         * masuk log aplikasi agar tidak hilang diam-diam.
         */
        try {
            $actor = Auth::user();

            ActivityLog::create([
                'user_id' => $actor?->getAuthIdentifier(),
                'actor_name' => $actor instanceof User ? $actor->name : null,
                'action' => $action,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'description' => $description === null ? null : mb_substr($description, 0, 300),
                'properties' => $properties === [] ? null : $this->redact($properties),
                'ip_address' => Request::ip(),
                'user_agent' => mb_substr((string) Request::userAgent(), 0, 300),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Jejak audit gagal dicatat.', [
                'action' => $action,
                'pesan' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Menyaring nilai rahasia, termasuk yang bersarang.
     *
     * @param  array<array-key, mixed>  $properties
     * @return array<array-key, mixed>
     */
    private function redact(array $properties): array
    {
        $clean = [];

        foreach ($properties as $key => $value) {
            if (is_string($key) && in_array(mb_strtolower($key), self::FORBIDDEN, true)) {
                $clean[$key] = '[disensor]';

                continue;
            }

            $clean[$key] = is_array($value) ? $this->redact($value) : $value;
        }

        return $clean;
    }
}
