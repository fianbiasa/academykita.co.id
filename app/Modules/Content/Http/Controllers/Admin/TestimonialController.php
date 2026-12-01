<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Models\Testimonial;
use App\Modules\Shared\Enums\UserRole;
use App\Rules\TautanVideoDikenali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

class TestimonialController
{
    public function index(): Response
    {
        return inertia('admin/testimonials/index', [
            'testimonials' => Testimonial::query()
                ->with('scheme:id,name')
                ->orderBy('sort_order')
                ->orderByDesc('id')
                ->get()
                ->map(fn (Testimonial $item): array => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'job_title' => $item->job_title,
                    'company_name' => $item->company_name,
                    'content' => $item->content,
                    'video_url' => $item->video_url,
                    'rating' => $item->rating,
                    'training_scheme_id' => $item->training_scheme_id,
                    'schemeName' => $item->scheme?->name,
                    'is_published' => $item->is_published,
                    'sort_order' => $item->sort_order,
                ])
                ->all(),
            'schemes' => TrainingScheme::orderBy('name')->get(['id', 'name'])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Testimonial::create($this->validated($request));

        return back()->with('success', 'Testimoni berhasil ditambahkan.');
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $testimonial->update($this->validated($request));

        return back()->with('success', 'Testimoni berhasil diperbarui.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();

        return back()->with('success', 'Testimoni dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        abort_unless($request->user()?->hasRole(UserRole::Owner, UserRole::Staff), 403);

        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:180'],
            'training_scheme_id' => ['nullable', Rule::exists('training_schemes', 'id')],
            'content' => ['required', 'string', 'min:20', 'max:2000'],
            'video_url' => ['nullable', 'string', 'max:500', new TautanVideoDikenali],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'is_published' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], [
            'name' => 'nama',
            'content' => 'isi testimoni',
            'video_url' => 'tautan video',
            'rating' => 'rating',
            'training_scheme_id' => 'skema pelatihan',
        ]);
    }
}
