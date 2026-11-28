<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Corporate\Events;

use App\Modules\Corporate\Models\CorporateInquiry;
use Illuminate\Foundation\Events\Dispatchable;

class InquiryReceived
{
    use Dispatchable;

    public function __construct(public readonly CorporateInquiry $inquiry) {}
}
