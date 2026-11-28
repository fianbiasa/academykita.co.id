<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Events;

use App\Modules\Enrollment\Models\EnrollmentDocument;
use Illuminate\Foundation\Events\Dispatchable;

class DocumentReviewed
{
    use Dispatchable;

    public function __construct(
        public readonly EnrollmentDocument $document,
        public readonly bool $approved,
    ) {}
}
