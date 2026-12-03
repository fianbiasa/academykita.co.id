<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Http\Requests;

use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Enums\CourseLevel;
use App\Modules\Learning\Models\Course;
use App\Modules\Platform\Concerns\SanitisesHtml;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\File;

class StoreCourseRequest extends FormRequest
{
    use SanitisesHtml;

    /**
     * @return list<string>
     */
    protected function htmlFields(): array
    {
        return ['description'];
    }

    public function authorize(): bool
    {
        /*
         * Mentor ikut, sejak ia boleh menyusun kelasnya sendiri.
         *
         * Yang membatasinya bukan di sini melainkan di controller:
         * daftarnya disaring ke kelas buatannya, dan kolom penerbitan,
         * harga, serta tipe akses dibuang dari permintaannya. Memeriksa
         * kepemilikan di sini tidak mungkin — kelasnya belum ada saat
         * permintaan pembuatan tiba.
         */
        return (bool) $this->user()?->hasRole(
            UserRole::Owner,
            UserRole::Staff,
            UserRole::Mentor,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $course = $this->route('course');
        $courseId = $course instanceof Course ? $course->id : null;

        return [
            'training_scheme_id' => ['nullable', Rule::exists('training_schemes', 'id')],
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:210', Rule::unique('courses', 'slug')->ignore($courseId)],
            'summary' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string'],
            'level' => ['required', new Enum(CourseLevel::class)],
            'estimated_minutes' => ['nullable', 'integer', 'min:1', 'max:60000'],
            'access_duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'requires_sequential' => ['boolean'],
            'thumbnail' => ['nullable', File::image()->max(2 * 1024)],
            ...$this->aturanKeputusanLembaga(),
        ];
    }

    /**
     * Tipe akses, harga, dan penerbitan: tiga keputusan lembaga.
     *
     * Mentor tidak mengirim ketiganya — formulirnya memang tidak
     * menampilkannya, dan controller membuangnya dari permintaan mentor
     * sebelum menyimpan. Mewajibkannya di sini berarti menolak setiap
     * kelas yang dibuat mentor karena kolom yang tidak pernah ia lihat,
     * dengan galat yang juga tidak punya tempat tampil di layarnya —
     * tombol "Buat Kelas" sekadar diam. Itu yang terjadi sampai 3
     * Desember 2026.
     *
     * Dilonggarkan, BUKAN diisikan nilai bawaan di sini: mengarang
     * `access_type` untuk mentor membuat aturan `price` ikut menyala
     * pada kelas berbayar yang sedang ia sunting, dan kolom harganya pun
     * tidak ada di layarnya — bug yang sama persis, berpindah kolom.
     *
     * Melonggarkan aturannya tidak membuka apa pun: yang menegakkan
     * batas mentor adalah CourseController::withUpload(), yang membuang
     * ketiga kolom ini dari permintaan mentor entah terkirim atau tidak.
     *
     * @return array<string, mixed>
     */
    private function aturanKeputusanLembaga(): array
    {
        if ($this->user()?->isMentor()) {
            return [
                'access_type' => ['nullable', new Enum(CourseAccessType::class)],
                'price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
                'is_published' => ['nullable', 'boolean'],
            ];
        }

        return [
            'access_type' => ['required', new Enum(CourseAccessType::class)],

            // Kelas berbayar langsung tanpa harga akan tampil "gratis" di
            // katalog sekaligus menolak pembelian — tidak ada yang bisa
            // dibayarkan.
            'price' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999',
                Rule::requiredIf(fn (): bool => $this->input('access_type') === CourseAccessType::Purchasable->value),
            ],

            'is_published' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'training_scheme_id' => 'skema pelatihan',
            'title' => 'judul',
            'level' => 'tingkat',
            'estimated_minutes' => 'perkiraan durasi',
            'access_type' => 'tipe akses',
            'price' => 'harga',
            'access_duration_days' => 'masa akses',
            'thumbnail' => 'gambar sampul',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'price.required' => 'Kelas yang dapat dibeli wajib punya harga.',
        ];
    }
}
