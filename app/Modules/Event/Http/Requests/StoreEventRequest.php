<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Http\Requests;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Event\Enums\EventStatus;
use App\Modules\Event\Enums\EventType;
use App\Modules\Event\Models\Event;
use App\Modules\Platform\Concerns\SanitisesHtml;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreEventRequest extends FormRequest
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
        return (bool) $this->user()?->hasRole(UserRole::Owner, UserRole::Staff);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $event = $this->route('event');
        $eventId = $event instanceof Event ? $event->id : null;

        return [
            'title' => ['required', 'string', 'max:220'],
            'slug' => ['required', 'string', 'max:230', Rule::unique('events', 'slug')->ignore($eventId)],
            'type' => ['required', new Enum(EventType::class)],
            'description' => ['nullable', 'string'],
            'delivery_mode' => ['required', new Enum(DeliveryMode::class)],

            // Acara tatap muka tanpa nama lokasi tidak dapat dihadiri, dan
            // acara daring tanpa tautan tidak dapat diikuti.
            'location_name' => ['nullable', 'required_unless:delivery_mode,online', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:500'],
            'maps_url' => ['nullable', 'url', 'max:255'],
            'online_url' => ['nullable', 'required_unless:delivery_mode,offline', 'url', 'max:255'],

            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'registration_closes_at' => ['nullable', 'date', 'before_or_equal:starts_at'],

            // Null berarti tanpa batas kursi; nol berarti nol kursi.
            'quota' => ['nullable', 'integer', 'min:1', 'max:5000'],

            'price' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'speakers' => ['nullable', 'array', 'max:20'],
            'speakers.*.name' => ['required', 'string', 'max:150'],
            'speakers.*.title' => ['nullable', 'string', 'max:150'],
            'speakers.*.bio' => ['nullable', 'string', 'max:600'],
            'status' => ['required', new Enum(EventStatus::class)],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'slug' => 'slug',
            'type' => 'jenis acara',
            'description' => 'deskripsi',
            'delivery_mode' => 'metode pelaksanaan',
            'location_name' => 'nama lokasi',
            'online_url' => 'tautan ruang daring',
            'starts_at' => 'waktu mulai',
            'ends_at' => 'waktu selesai',
            'registration_closes_at' => 'penutupan pendaftaran',
            'quota' => 'kuota',
            'price' => 'harga tiket',
            'status' => 'status',
            'cover' => 'gambar sampul',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'location_name.required_unless' => 'Nama lokasi wajib diisi untuk acara tatap muka maupun hibrida.',
            'online_url.required_unless' => 'Tautan ruang daring wajib diisi untuk acara daring maupun hibrida.',
            'ends_at.after' => 'Waktu selesai harus setelah waktu mulai.',
            'registration_closes_at.before_or_equal' => 'Pendaftaran tidak boleh ditutup setelah acara dimulai.',
        ];
    }
}
