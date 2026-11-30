<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Concerns\HasLocalizedText;
use App\Modules\Catalog\Database\Factories\CertificationBodyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lembaga yang menerbitkan sertifikat sebuah skema pelatihan.
 *
 * Dulu berupa enum berisi empat case. Dijadikan tabel karena daftarnya
 * memang tumbuh: KITA bekerja sama dengan LSP yang berbeda-beda, dan
 * menambahkan satu nama tidak boleh menuntut rilis kode.
 *
 * @property int $id
 * @property string $name
 * @property string|null $name_en
 * @property string $slug
 */
#[Fillable(['name', 'name_en', 'slug', 'description', 'sort_order'])]
class CertificationBody extends Model
{
    /** @use HasFactory<CertificationBodyFactory> */
    use HasFactory, HasLocalizedText;

    /**
     * @return HasMany<TrainingScheme, $this>
     */
    public function schemes(): HasMany
    {
        return $this->hasMany(TrainingScheme::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
