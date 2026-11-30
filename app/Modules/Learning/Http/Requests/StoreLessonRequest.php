<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Http\Requests;

use App\Modules\Learning\Enums\LessonType;
use App\Modules\Learning\Enums\VideoProvider;
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Platform\Concerns\SanitisesHtml;
use App\Modules\Shared\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\File;

class StoreLessonRequest extends FormRequest
{
    use SanitisesHtml;

    /**
     * @return list<string>
     */
    protected function htmlFields(): array
    {
        return ['content'];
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
        $lesson = $this->route('lesson');
        $lesson = $lesson instanceof Lesson ? $lesson : null;

        $type = $this->input('type');

        return [
            'title' => ['required', 'string', 'max:200'],

            /*
             * Keunikan slug ditegakkan untuk seluruh course, bukan hanya
             * modulnya. URL pelajaran berbentuk /kelas/{course}/{lesson},
             * sehingga dua pelajaran berslug sama di course yang sama akan
             * saling menutupi — meski berada di modul berbeda. Indeks unik
             * basis data hanya mampu menjamin tingkat modul; lihat
             * migrasinya untuk alasannya.
             */
            'slug' => [
                'required', 'string', 'max:210',
                Rule::unique('lessons', 'slug')
                    ->whereIn('course_module_id', $this->moduleIdsOfCourse())
                    ->ignore($lesson?->id),
            ],

            'type' => ['required', new Enum(LessonType::class)],
            'content' => [
                'nullable', 'string',
                Rule::requiredIf(fn (): bool => $type === LessonType::Text->value),
            ],
            'video_provider' => [
                'nullable', new Enum(VideoProvider::class),
                Rule::requiredIf(fn (): bool => $type === LessonType::Video->value),
            ],
            'video_url' => [
                'nullable', 'url', 'max:255',
                Rule::requiredIf(fn (): bool => $type === LessonType::Video->value
                    && $this->input('video_provider') !== VideoProvider::Upload->value),
            ],
            'external_url' => [
                'nullable', 'url', 'max:255',
                Rule::requiredIf(fn (): bool => in_array(
                    $type,
                    [LessonType::Link->value, LessonType::Live->value],
                    true,
                )),
            ],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:86400'],
            'is_preview' => ['boolean'],
            'attachment' => ['nullable', File::types(['pdf'])->max(20 * 1024)],
        ];
    }

    /**
     * Seluruh modul milik course yang sama dengan pelajaran ini.
     *
     * @return list<int>
     */
    private function moduleIdsOfCourse(): array
    {
        $lesson = $this->route('lesson');
        $module = $this->route('module');

        $courseId = match (true) {
            $lesson instanceof Lesson => $lesson->module?->course_id,
            $module instanceof CourseModule => $module->course_id,
            default => null,
        };

        if ($courseId === null) {
            return [];
        }

        $ids = CourseModule::where('course_id', $courseId)->pluck('id')->all();

        return array_values(array_map(intval(...), $ids));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'judul pelajaran',
            'type' => 'tipe pelajaran',
            'content' => 'isi',
            'video_provider' => 'penyedia video',
            'video_url' => 'tautan video',
            'external_url' => 'tautan',
            'duration_seconds' => 'durasi',
            'attachment' => 'lampiran',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.unique' => 'Slug ini sudah dipakai pelajaran lain di kelas yang sama.',
            'content.required' => 'Pelajaran bertipe teks wajib punya isi.',
            'video_url.required' => 'Tautan video wajib diisi untuk YouTube dan Vimeo.',
            'external_url.required' => 'Pelajaran bertipe tautan atau sesi langsung wajib punya tautan.',
        ];
    }
}
