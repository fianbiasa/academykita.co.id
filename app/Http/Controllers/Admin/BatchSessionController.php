<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Admin;

use App\Modules\Enrollment\Models\Attendance;
use App\Modules\Scheduling\Enums\SessionType;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Models\BatchSession;
use DateTimeInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Inertia\Response;

/**
 * Sesi (pertemuan) sebuah batch.
 *
 * Tabel `batch_sessions` ada sejak F0 dan dibaca di enam tempat —
 * halaman publik batch, dasbor mentor, presensi, QR check-in, materi
 * peserta, laporan operasional — tetapi tidak punya jalur tulis sama
 * sekali. Yang pernah mengisinya hanya penyemai demo. Di produksi: nol
 * baris.
 *
 * Akibatnya berantai, dan tidak satu pun bergejala:
 *
 * 1. Presensi dicatat per sesi. Tanpa sesi, kehadiran tidak dapat
 *    direkam sama sekali.
 * 2. `CertificateEligibility` MELEWATI syarat kehadiran ketika batch
 *    tidak punya sesi — keringanan yang masuk akal saat ditulis, tetapi
 *    yang berarti setiap sertifikat terbit tanpa pernah memeriksa
 *    kehadiran siapa pun.
 *
 * Tinggal di composition root: sesinya milik Scheduling, presensinya
 * milik Enrollment, dan Scheduling tidak boleh bergantung pada
 * Enrollment. Lihat dokumentasi/ARSITEKTUR.md §3.
 */
class BatchSessionController
{
    /**
     * Jam bawaan saat sesi dibuat otomatis. Staf tetap dapat
     * mengubahnya, baik sebelum maupun sesudah sesinya lahir.
     */
    private const JAM_MULAI = '08:00';

    private const JAM_SELESAI = '16:00';

    public function index(Batch $batch): Response
    {
        $batch->load(['scheme:id,name', 'mentors']);

        $sesi = BatchSession::query()
            ->where('batch_id', $batch->getKey())
            ->with('mentor:id,name')
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();

        $presensi = Attendance::query()
            ->whereIn('batch_session_id', $sesi->modelKeys())
            ->selectRaw('batch_session_id, COUNT(*) as jumlah')
            ->groupBy('batch_session_id')
            ->pluck('jumlah', 'batch_session_id');

        return inertia('admin/batches/sessions', [
            'batch' => [
                'id' => $batch->id,
                'code' => $batch->code,
                'schemeName' => $batch->scheme?->name,
                'startDate' => $batch->start_date->toDateString(),
                'endDate' => $batch->end_date->toDateString(),
                'dayCount' => (int) $batch->start_date->diffInDays($batch->end_date) + 1,
            ],
            'sessions' => $sesi->map(fn (BatchSession $satu): array => [
                'id' => $satu->id,
                'title' => $satu->title,
                'session_date' => $satu->session_date->toDateString(),
                'start_time' => substr((string) $satu->start_time, 0, 5),
                'end_time' => substr((string) $satu->end_time, 0, 5),
                'type' => $satu->type->value,
                'typeLabel' => $satu->type->label(),
                'mentor_id' => $satu->mentor_id,
                'mentorName' => $satu->mentor?->name,
                'room' => $satu->room,
                'online_meeting_url' => $satu->online_meeting_url,
                'description' => $satu->description,
                'attendanceCount' => (int) ($presensi[$satu->getKey()] ?? 0),
            ])->all(),
            'types' => collect(SessionType::cases())
                ->map(fn (SessionType $type): array => [
                    'value' => $type->value,
                    'label' => $type->label(),
                ])
                ->all(),
            'mentorOptions' => $this->pengajarBatch($batch),
            'defaults' => [
                'start_time' => self::JAM_MULAI,
                'end_time' => self::JAM_SELESAI,
            ],
        ]);
    }

    public function store(Request $request, Batch $batch): RedirectResponse
    {
        BatchSession::create(
            $this->validated($request, $batch) + ['batch_id' => $batch->getKey()],
        );

        return back()->with('success', 'Sesi ditambahkan.');
    }

    public function update(Request $request, BatchSession $session): RedirectResponse
    {
        $batch = $session->batch;
        abort_if($batch === null, 404);

        $batch->load('mentors');
        $session->update($this->validated($request, $batch));

        return back()->with('success', 'Sesi diperbarui.');
    }

    /**
     * Sesi yang presensinya sudah direkam tidak boleh dihapus.
     *
     * `attendances.batch_session_id` memakai cascade delete, jadi
     * menghapus sesinya ikut melenyapkan seluruh catatan kehadiran
     * pesertanya — diam-diam. Persentase kehadiran mereka berubah tanpa
     * ada yang tahu sebabnya, dan itulah yang menjadi dasar terbitnya
     * sertifikat.
     */
    public function destroy(BatchSession $session): RedirectResponse
    {
        $jumlah = Attendance::where('batch_session_id', $session->getKey())->count();

        if ($jumlah > 0) {
            return back()->withErrors([
                'session' => "Sesi ini sudah memiliki {$jumlah} catatan presensi. "
                    .'Menghapusnya akan ikut menghapus kehadiran peserta.',
            ]);
        }

        $session->delete();

        return back()->with('success', 'Sesi dihapus.');
    }

    /**
     * Membuat satu sesi untuk setiap hari batch yang belum punya sesi.
     *
     * Batch 12 hari berarti 12 pertemuan. Mengetiknya satu per satu
     * adalah pekerjaan yang tidak akan dikerjakan siapa pun — dan sesi
     * yang tidak pernah dibuat berarti kehadiran yang tidak pernah
     * terekam.
     *
     * Hanya mengisi hari yang masih kosong. Menjalankannya dua kali
     * tidak menggandakan apa pun, dan ia dapat dipakai menambal hari
     * yang tertinggal setelah tanggal batch diperpanjang.
     */
    public function generate(Request $request, Batch $batch): RedirectResponse
    {
        $validated = $request->validate([
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ], [], ['start_time' => 'jam mulai', 'end_time' => 'jam selesai']);

        $sudahAda = BatchSession::query()
            ->where('batch_id', $batch->getKey())
            ->pluck('session_date')
            ->map(static fn (mixed $tanggal): string => $tanggal instanceof DateTimeInterface
                ? $tanggal->format('Y-m-d')
                : (string) $tanggal)
            ->all();

        $dibuat = 0;

        DB::transaction(function () use ($batch, $validated, $sudahAda, &$dibuat): void {
            /*
             * Tanggalnya ditugaskan ulang, bukan dimutasi.
             *
             * Aplikasi ini memakai CarbonImmutable (AppServiceProvider
             * baris 43), sehingga `$tanggal->addDay()` memulangkan objek
             * baru dan membiarkan yang lama tetap di hari pertama. Tanpa
             * penugasan ulang, perulangan ini tidak pernah berakhir —
             * dan yang terlihat di produksi hanyalah permintaan yang
             * menggantung sampai batas waktu PHP.
             */
            $tanggal = $batch->start_date;
            $hari = 1;

            while ($tanggal->lessThanOrEqualTo($batch->end_date)) {
                if (! in_array($tanggal->toDateString(), $sudahAda, true)) {
                    BatchSession::create([
                        'batch_id' => $batch->getKey(),
                        'title' => "Hari ke-{$hari}",
                        'session_date' => $tanggal->toDateString(),
                        'start_time' => $validated['start_time'],
                        'end_time' => $validated['end_time'],
                        'type' => SessionType::Teori,
                        'sort_order' => $hari,
                    ]);

                    $dibuat++;
                }

                $tanggal = $tanggal->addDay();
                $hari++;
            }
        });

        return back()->with(
            'success',
            $dibuat === 0
                ? 'Setiap hari batch ini sudah punya sesi.'
                : "{$dibuat} sesi dibuat.",
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Batch $batch): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            /*
             * Tanggalnya dipagari rentang batch. Sesi di luar rentangnya
             * tetap menambah pembagi persentase kehadiran, sehingga satu
             * salah ketik tahun menjatuhkan kehadiran SELURUH peserta
             * batch itu di bawah ambang — dan yang terbaca staf hanyalah
             * sertifikat yang tiba-tiba tidak boleh terbit, tanpa
             * petunjuk ke sesi yang menyebabkannya.
             */
            'session_date' => [
                'required',
                'date',
                'after_or_equal:'.$batch->start_date->toDateString(),
                'before_or_equal:'.$batch->end_date->toDateString(),
            ],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'type' => ['required', new Enum(SessionType::class)],
            /*
             * Pengajarnya harus yang ditugaskan pada batch ini. Mentor
             * lain tidak akan dapat membuka sesinya — seluruh halaman
             * mentor menyaring lewat `batch_mentors` — sehingga sesi yang
             * ditautkan kepadanya adalah sesi yang tidak dapat
             * dipresensi siapa pun.
             */
            'mentor_id' => ['nullable', 'integer', Rule::in($batch->mentors->modelKeys())],
            'room' => ['nullable', 'string', 'max:120'],
            'online_meeting_url' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'title' => 'judul sesi',
            'session_date' => 'tanggal sesi',
            'start_time' => 'jam mulai',
            'end_time' => 'jam selesai',
            'type' => 'jenis sesi',
            'mentor_id' => 'pengajar',
            'room' => 'ruang',
            'online_meeting_url' => 'tautan meeting',
        ]);
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function pengajarBatch(Batch $batch): array
    {
        $daftar = [];

        foreach ($batch->mentors as $mentor) {
            $daftar[] = ['id' => (int) $mentor->id, 'name' => $mentor->name];
        }

        return $daftar;
    }
}
