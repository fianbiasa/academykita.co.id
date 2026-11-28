<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Contracts\OperationalMail;
use App\Modules\Platform\Contracts\SettingStore;
use App\Modules\Platform\Jobs\SendKirimEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\View;

/**
 * Menyusun dan mengantrekan email operasional.
 *
 * Seluruh email memakai satu tata letak bermerek, dan setiap kiriman diberi
 * kunci idempotensi sehingga percobaan ulang — baik oleh antrean maupun oleh
 * staf yang menekan tombol dua kali — tidak menghasilkan email ganda.
 */
class OperationalMailer implements OperationalMail
{
    public function __construct(private readonly SettingStore $settings) {}

    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     * @param  array<string, scalar|null>  $metadata
     */
    public function queue(
        string $to,
        string $subject,
        string $heading,
        string $view,
        array $data = [],
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        ?string $idempotencyKey = null,
        array $metadata = [],
        ?string $purpose = null,
        ?object $related = null,
    ): void {
        $html = View::make($view, [
            ...$data,
            'subject' => $subject,
            'heading' => $heading,
            'actionUrl' => $actionUrl,
            'actionLabel' => $actionLabel,
            'company' => [
                'legalName' => $this->settings->get('company.legal_name'),
                'address' => $this->settings->get('contact.address'),
                'email' => $this->settings->get('contact.email'),
            ],
        ])->render();

        SendKirimEmail::dispatch(
            $to,
            $subject,
            $html,
            $idempotencyKey,
            $metadata,
            $purpose,
            $related instanceof Model ? $related->getMorphClass() : null,
            $related instanceof Model ? (int) $related->getKey() : null,
        );
    }
}
