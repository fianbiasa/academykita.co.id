<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Exceptions;

use RuntimeException;

/**
 * Pengajuan pencairan ditolak beserta alasannya.
 *
 * Pesannya ditulis untuk dibaca afiliat, bukan untuk log: seluruhnya
 * dikembalikan apa adanya ke layar pengajuan.
 */
class PayoutNotAllowed extends RuntimeException {}
