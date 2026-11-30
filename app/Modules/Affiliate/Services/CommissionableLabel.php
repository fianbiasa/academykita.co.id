<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Services;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Event\Models\Event;
use App\Modules\Learning\Models\Course;
use Illuminate\Database\Eloquent\Model;

/**
 * Nama item yang dikomisikan, untuk ditampilkan di layar komisi.
 *
 * Item komisi bersifat polimorfik dan setiap modul menamai kolom
 * judulnya sendiri: acara dan kelas online memakai `title`, skema
 * pelatihan memakai `name`.
 *
 * Sebelum berkas ini ada, kedua layar komisi membaca `->name` untuk
 * semua jenis item. Eloquent mengembalikan null — bukan galat — untuk
 * atribut yang tidak ada pada modelnya, sehingga nama item selalu kosong
 * tanpa satu pun pesan kesalahan di mana pun.
 */
final class CommissionableLabel
{
    public static function for(?Model $item): ?string
    {
        return match (true) {
            $item instanceof Event, $item instanceof Course => $item->title,
            $item instanceof TrainingScheme => $item->name,
            default => null,
        };
    }
}
