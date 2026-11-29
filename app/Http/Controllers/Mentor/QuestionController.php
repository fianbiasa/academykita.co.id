<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Mentor\Concerns\AuthorizesTeaching;
use App\Modules\Learning\Enums\QuestionType;
use App\Modules\Learning\Models\Question;
use App\Modules\Learning\Models\QuestionOption;
use App\Modules\Learning\Models\Quiz;
use App\Modules\Platform\Contracts\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\File;

/**
 * Soal dan pilihan jawabannya.
 */
class QuestionController
{
    use AuthorizesTeaching;

    public function __construct(private readonly MediaStorage $uploader) {}

    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        $this->assertTeaches($request->user(), $quiz->course);

        $validated = $this->validateQuestion($request);

        DB::transaction(function () use ($quiz, $validated, $request): void {
            $question = $quiz->questions()->create([
                'type' => $validated['type'],
                'text' => $validated['text'],
                'score' => $validated['score'],
                'explanation' => $validated['explanation'] ?? null,
                'image_path' => $request->hasFile('image')
                    ? $this->uploader->replace(null, $request->file('image'), 'kuis/soal')
                    : null,
                'sort_order' => (int) $quiz->questions()->max('sort_order') + 1,
            ]);

            $this->syncOptions($question, $validated['options'] ?? []);
        });

        return back()->with('success', 'Soal ditambahkan.');
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $this->assertTeaches($request->user(), $question->quiz?->course);

        $validated = $this->validateQuestion($request);

        DB::transaction(function () use ($question, $validated, $request): void {
            $question->update([
                'type' => $validated['type'],
                'text' => $validated['text'],
                'score' => $validated['score'],
                'explanation' => $validated['explanation'] ?? null,
                'image_path' => $request->hasFile('image')
                    ? $this->uploader->replace($question->image_path, $request->file('image'), 'kuis/soal')
                    : $question->image_path,
            ]);

            $this->syncOptions($question, $validated['options'] ?? []);
        });

        return back()->with('success', 'Soal diperbarui.');
    }

    public function destroy(Request $request, Question $question): RedirectResponse
    {
        $this->assertTeaches($request->user(), $question->quiz?->course);

        $question->delete();

        return back()->with('success', 'Soal dihapus.');
    }

    /**
     * Menulis ulang pilihan jawaban sebuah soal.
     *
     * Pilihan lama dihapus, bukan dicocokkan satu per satu. Jawaban peserta
     * menyimpan id pilihan, sehingga percobaan lama kehilangan rujukannya —
     * itu sebabnya soal yang sudah dikerjakan sebaiknya tidak diubah, dan
     * peringatannya ditampilkan di penyusun.
     *
     * @param  list<array{text: string, is_correct?: bool}>  $options
     */
    private function syncOptions(Question $question, array $options): void
    {
        if (! $question->type->isAutoGradable()) {
            $question->options()->delete();

            return;
        }

        $question->options()->delete();

        foreach ($options as $index => $option) {
            QuestionOption::create([
                'question_id' => $question->getKey(),
                'text' => $option['text'],
                'is_correct' => (bool) ($option['is_correct'] ?? false),
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateQuestion(Request $request): array
    {
        $type = $request->input('type');
        $needsOptions = in_array($type, [
            QuestionType::SingleChoice->value,
            QuestionType::MultipleChoice->value,
            QuestionType::TrueFalse->value,
        ], true);

        return $request->validate([
            'type' => ['required', new Enum(QuestionType::class)],
            'text' => ['required', 'string', 'max:5000'],
            'score' => ['required', 'integer', 'min:1', 'max:100'],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', File::image()->max(2 * 1024)],
            'options' => [$needsOptions ? 'required' : 'nullable', 'array', 'max:10'],
            'options.*.text' => ['required', 'string', 'max:1000'],
            'options.*.is_correct' => ['boolean'],
        ], [
            'options.required' => 'Soal pilihan wajib punya daftar jawaban.',
        ], [
            'text' => 'pertanyaan',
            'score' => 'bobot nilai',
            'explanation' => 'pembahasan',
            'image' => 'gambar soal',
        ]);
    }
}
