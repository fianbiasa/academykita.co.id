<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Http\Controllers\Admin;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Learning\Concerns\MembatasiKelasMentor;
use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Enums\CourseLevel;
use App\Modules\Learning\Http\Requests\StoreCourseRequest;
use App\Modules\Learning\Jobs\GrantCourseAccessForCourse;
use App\Modules\Learning\Models\Course;
use App\Modules\Platform\Contracts\MediaStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class CourseController
{
    use MembatasiKelasMentor;

    public function __construct(private readonly MediaStorage $uploader) {}

    public function index(Request $request): Response
    {
        return inertia('admin/courses/index', [
            'courses' => Course::query()
                ->tap(fn ($q) => $this->batasiMilikMentor($q, $request))
                ->with('scheme:id,name')
                ->withCount(['modules', 'enrollments'])
                ->when($request->string('cari')->toString(), fn ($q, $term) => $q->where('title', 'like', cari_like($term)))
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Course $course): array => [
                    'id' => $course->id,
                    'title' => $course->title,
                    'slug' => $course->slug,
                    'schemeName' => $course->scheme?->name,
                    'level' => $course->level->label(),
                    'accessType' => $course->access_type->label(),
                    'price' => $course->price,
                    'modulesCount' => $course->modules_count,
                    'enrollmentsCount' => $course->enrollments_count,
                    'isPublished' => $course->is_published,
                ]),
            'filters' => ['cari' => $request->string('cari')->toString()],
        ]);
    }

    public function create(): Response
    {
        return inertia('admin/courses/form', $this->formOptions() + ['course' => null]);
    }

    public function store(StoreCourseRequest $request): RedirectResponse
    {
        $course = Course::create(
            $this->withUpload($request, null) + ['created_by' => $request->user()->id],
        );

        $this->bukaAksesBilaTerbit($course);

        return to_route('admin.courses.edit', $course)
            ->with('success', 'Kelas dibuat. Lanjutkan dengan menyusun modul dan pelajarannya.');
    }

    public function edit(Course $course): Response
    {
        $this->pastikanBolehMengelola($course);

        return inertia('admin/courses/form', $this->formOptions() + [
            'course' => [
                'id' => $course->id,
                'training_scheme_id' => $course->training_scheme_id,
                'title' => $course->title,
                'slug' => $course->slug,
                'summary' => $course->summary,
                'description' => $course->description,
                'level' => $course->level->value,
                'estimated_minutes' => $course->estimated_minutes,
                'access_type' => $course->access_type->value,
                'price' => $course->price,
                'access_duration_days' => $course->access_duration_days,
                'requires_sequential' => $course->requires_sequential,
                'is_published' => $course->is_published,
                'thumbnail_path' => $course->thumbnail_path,
            ],
        ]);
    }

    public function update(StoreCourseRequest $request, Course $course): RedirectResponse
    {
        $this->pastikanBolehMengelola($course);

        $course->update($this->withUpload($request, $course));

        $this->bukaAksesBilaTerbit($course);

        return back()->with('success', 'Kelas diperbarui.');
    }

    /**
     * Membuka kelas terbit bagi peserta skemanya yang sudah terdaftar.
     *
     * Dipanggil pada setiap penyimpanan, bukan hanya pada peralihan draf
     * menjadi terbit. Pekerjaannya tidak pernah menyentuh akses yang
     * sudah ada, sehingga memanggilnya berulang tidak merugikan — dan
     * memeriksa "apakah baru saja terbit" justru melewatkan keadaan yang
     * paling sering terjadi: kelas sudah lama terbit, lalu skemanya baru
     * ditautkan hari ini.
     *
     * Kelas draf berhenti sendiri di dalam GrantCourseAccess::forCourse().
     */
    private function bukaAksesBilaTerbit(Course $course): void
    {
        if ($course->is_published) {
            GrantCourseAccessForCourse::dispatch($course->getKey());
        }
    }

    public function destroy(Course $course): RedirectResponse
    {
        $this->pastikanBolehMengelola($course);

        $course->delete();

        return to_route('admin.courses.index')->with('success', 'Kelas diarsipkan.');
    }

    /**
     * Mentor hanya melihat kelas yang ia buat sendiri.
     *
     * Bukan kelas pada skema yang ia ampu — penyaringan itu menuntut
     * penelusuran lewat batch, dan Learning tidak boleh mengimpor
     * Scheduling. Pembatasannya juga masuk akal dengan sendirinya:
     * menyunting judul, harga, dan penerbitan kelas milik lembaga
     * adalah tindakan pengelolaan, bukan pengajaran.
     *
     * @param  Builder<Course>  $query
     */
    private function batasiMilikMentor(Builder $query, Request $request): void
    {
        if ($request->user()->isMentor()) {
            $query->where('created_by', $request->user()->id);
        }
    }

    /**
     * Menukar berkas unggahan menjadi path tersimpan.
     *
     * @return array<string, mixed>
     */
    private function withUpload(StoreCourseRequest $request, ?Course $course): array
    {
        $data = $request->validated();
        unset($data['thumbnail']);

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $this->uploader->replace(
                $course?->thumbnail_path,
                $request->file('thumbnail'),
                'kelas/sampul',
            );
        }

        /*
         * Mentor tidak dapat menerbitkan kelas, menentukan harganya,
         * maupun mengubah tipe aksesnya.
         *
         * Ketiganya keputusan lembaga, bukan pengajaran: yang terbit
         * tampil di etalase KITA, dan yang berharga menagih uang atas
         * nama KITA. Mentor menyusun materinya; Owner atau Staf yang
         * memutuskan kapan ia tayang dan berapa harganya.
         *
         * Ditegakkan di sini, bukan sekadar dengan menyembunyikan
         * kolomnya di formulir — kolom yang disembunyikan tetap dapat
         * dikirim siapa pun yang menyusun permintaannya sendiri.
         */
        if ($request->user()->isMentor()) {
            unset($data['is_published'], $data['price'], $data['access_type']);

            if ($course === null) {
                $data['is_published'] = false;
                $data['access_type'] = CourseAccessType::EnrolledOnly->value;
            }
        }

        /*
         * Harga hanya bermakna pada kelas yang dapat dibeli. Membiarkannya
         * terisi setelah tipe akses diubah membuat katalog menampilkan
         * harga untuk kelas yang sebenarnya gratis.
         *
         * Yang dibaca adalah tipe akses SETELAH penyuntingan ini — dan
         * ketika permintaannya tidak membawanya sama sekali, tipe akses
         * kelas yang sudah tersimpan. Membaca `$data` saja menihilkan
         * harga setiap kali mentor menyunting kelas berbayar: kolom itu
         * baru saja dibuang dari permintaannya tepat di atas, sehingga
         * kelasnya tampak "bukan berbayar" dan harganya ikut hilang —
         * padahal mentor tidak pernah diminta, apalagi berwenang,
         * menyentuh keduanya.
         */
        $tipeAkses = $data['access_type'] ?? $course?->access_type->value;

        if ($tipeAkses !== CourseAccessType::Purchasable->value) {
            $data['price'] = null;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'schemes' => TrainingScheme::orderBy('name')->get(['id', 'name'])->all(),
            'levels' => collect(CourseLevel::cases())
                ->map(fn (CourseLevel $level): array => ['value' => $level->value, 'label' => $level->label()])
                ->all(),
            'accessTypes' => collect(CourseAccessType::cases())
                ->map(fn (CourseAccessType $type): array => ['value' => $type->value, 'label' => $type->label()])
                ->all(),
        ];
    }
}
