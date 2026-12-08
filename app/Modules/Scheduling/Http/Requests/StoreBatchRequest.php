<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Http\Requests;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Scheduling\Enums\BatchMentorRole;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole(UserRole::Owner, UserRole::Staff);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $batch = $this->route('batch');
        $batchId = $batch instanceof Batch ? $batch->id : null;

        return [
            'training_scheme_id' => ['required', Rule::exists('training_schemes', 'id')],
            'company_id' => ['nullable', Rule::exists('companies', 'id')],
            'code' => ['required', 'string', 'max:40', Rule::unique('batches', 'code')->ignore($batchId)],
            'title' => ['nullable', 'string', 'max:200'],
            'delivery_mode' => ['required', new Enum(DeliveryMode::class)],
            'location_name' => ['nullable', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:1000'],
            'maps_url' => ['nullable', 'url', 'max:500'],
            'online_meeting_url' => ['nullable', 'url', 'max:500'],

            /*
             * Hanya tautan undangan WhatsApp yang diterima.
             *
             * Kolom ini dikirim mentah-mentah ke peserta lunas lewat
             * pesan WhatsApp mereka. Menerima sembarang URL berarti satu
             * salah tempel — tautan meeting, tautan draf, tautan milik
             * batch lain — langsung tersebar ke seluruh angkatan dan
             * tidak dapat ditarik kembali.
             */
            'whatsapp_group_url' => [
                'nullable',
                'url',
                'max:500',
                'regex:#^https://(chat\\.whatsapp\\.com|whatsapp\\.com/channel)/#i',
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'registration_closes_at' => ['nullable', 'date', 'before_or_equal:start_date'],
            'quota' => ['required', 'integer', 'min:1', 'max:500'],
            'min_participants' => ['nullable', 'integer', 'min:1', 'lte:quota'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'early_bird_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'early_bird_until' => ['nullable', 'date', 'required_with:early_bird_price', 'before:start_date'],
            'status' => ['required', new Enum(BatchStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],

            /*
             * Penugasan pengajar. Sebelum ini `batch_mentors` tidak punya
             * jalur tulis sama sekali, sehingga setiap mentor membuka area
             * kerjanya dan menemukan daftar batch kosong — tidak dapat
             * merekam presensi, tidak dapat menilai asesmen.
             */
            'mentors' => ['nullable', 'array', 'max:10'],
            'mentors.*.user_id' => [
                'nullable',
                'integer',
                /*
                 * Harus benar-benar berperan Mentor. Memeriksa keberadaan
                 * id saja membuat seorang peserta — atau siapa pun yang
                 * punya akun — dapat ditugaskan mengajar lewat id yang
                 * dikirim sendiri, lengkap dengan hak membuka daftar
                 * peserta dan merekam presensi mereka.
                 */
                Rule::exists('users', 'id')->where('role', UserRole::Mentor->value),
            ],
            'mentors.*.role' => ['nullable', new Enum(BatchMentorRole::class)],
            'mentors.*.fee' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'whatsapp_group_url.regex' => 'Tautan grup WhatsApp harus berupa undangan '
                .'WhatsApp, misalnya https://chat.whatsapp.com/XXXXXXXX.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'training_scheme_id' => 'skema pelatihan',
            'company_id' => 'perusahaan',
            'code' => 'kode batch',
            'delivery_mode' => 'metode pelaksanaan',
            'whatsapp_group_url' => 'tautan grup WhatsApp',
            'start_date' => 'tanggal mulai',
            'end_date' => 'tanggal selesai',
            'registration_closes_at' => 'batas pendaftaran',
            'quota' => 'kuota',
            'min_participants' => 'peserta minimum',
            'price' => 'harga',
            'early_bird_price' => 'harga early bird',
            'early_bird_until' => 'batas early bird',
            'status' => 'status',
        ];
    }
}
