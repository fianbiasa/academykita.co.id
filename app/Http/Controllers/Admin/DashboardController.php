<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Admin;

use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Enums\MessageStatus;
use App\Modules\Content\Models\ContactMessage;
use App\Modules\Content\Models\Post;
use App\Modules\Corporate\Models\CorporateInquiry;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Models\EnrollmentDocument;
use App\Modules\Platform\Models\ActivityLog;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Enums\ReviewStatus;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Ringkasan operasional harian untuk Staf dan Owner.
 *
 * Memadukan beberapa modul, sehingga tinggal di composition root.
 *
 * Susunannya mengikuti satu pertanyaan: apa yang menunggu dikerjakan
 * hari ini. Angka yang hanya enak dipandang — total peserta sepanjang
 * masa, jumlah artikel terbit — tidak menolong siapa pun yang baru
 * membuka layar ini pukul delapan pagi.
 */
class DashboardController
{
    /**
     * Panjang deret grafik. Dua minggu cukup memperlihatkan pola pekan
     * tanpa memadatkan batangnya menjadi garis.
     */
    private const HARI_GRAFIK = 14;

    public function __invoke(Request $request): Response
    {
        return inertia('admin/dashboard', [
            'salam' => [
                'nama' => $request->user()?->name,
                'peran' => $request->user()?->role->label(),
            ],
            'antrean' => $this->antrean(),
            'startingSoon' => $this->startingSoon(),
            'underMinimum' => $this->underMinimum(),
            'recentInquiries' => $this->recentInquiries(),
            'pendaftaranHarian' => $this->pendaftaranHarian(),
            'komposisiStatus' => $this->komposisiStatus(),
            'aktivitas' => $this->aktivitas(),
            'konten' => [
                'publishedSchemes' => TrainingScheme::published()->count(),
                'draftPosts' => Post::where('status', 'draft')->count(),
                'openBatches' => Batch::where('status', BatchStatus::Open->value)->count(),
                'runningBatches' => Batch::where('status', BatchStatus::Running->value)->count(),
            ],
        ]);
    }

    /**
     * Empat antrean yang benar-benar menuntut tindakan staf.
     *
     * @return array{documents: int, proofs: int, inquiries: int, messages: int, total: int}
     */
    private function antrean(): array
    {
        $documents = EnrollmentDocument::where('status', ReviewStatus::Pending->value)->count();
        $proofs = PaymentProof::where('status', ReviewStatus::Pending->value)->count();
        $inquiries = CorporateInquiry::where('status', 'new')->count();
        $messages = ContactMessage::where('status', MessageStatus::New->value)->count();

        return [
            'documents' => $documents,
            'proofs' => $proofs,
            'inquiries' => $inquiries,
            'messages' => $messages,
            'total' => $documents + $proofs + $inquiries + $messages,
        ];
    }

    /**
     * @return list<array{code: string, schemeName: string, startDate: string, quota: int, status: string}>
     */
    private function startingSoon(): array
    {
        $batches = Batch::query()
            ->whereIn('status', [BatchStatus::Open->value, BatchStatus::Closed->value])
            ->whereBetween('start_date', [today(), today()->addDays(7)])
            ->with('scheme:id,name')
            ->orderBy('start_date')
            ->get()
            ->map(fn (Batch $batch): array => [
                'code' => $batch->code,
                'schemeName' => $batch->scheme->name,
                'startDate' => $batch->start_date->toDateString(),
                'quota' => $batch->quota,
                'status' => $batch->status->label(),
            ])
            ->all();

        return array_values($batches);
    }

    /**
     * @return list<array{code: string, schemeName: string, startDate: string, minParticipants: int|null}>
     */
    private function underMinimum(): array
    {
        $batches = Batch::query()
            ->where('status', BatchStatus::Open->value)
            ->whereNotNull('min_participants')
            ->where('start_date', '<=', today()->addDays(14))
            ->with('scheme:id,name')
            ->get()
            ->map(fn (Batch $batch): array => [
                'code' => $batch->code,
                'schemeName' => $batch->scheme->name,
                'startDate' => $batch->start_date->toDateString(),
                'minParticipants' => $batch->min_participants,
            ])
            ->all();

        return array_values($batches);
    }

    /**
     * @return list<array{id: int, companyName: string, contactName: string, participantCount: int|null, status: string, createdAt: string|null}>
     */
    private function recentInquiries(): array
    {
        $inquiries = CorporateInquiry::query()
            ->open()
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (CorporateInquiry $inquiry): array => [
                'id' => $inquiry->id,
                'companyName' => $inquiry->company_name,
                'contactName' => $inquiry->contact_name,
                'participantCount' => $inquiry->participant_count,
                'status' => $inquiry->status->label(),
                'createdAt' => $inquiry->created_at?->toDateString(),
            ])
            ->all();

        return array_values($inquiries);
    }

    /**
     * Pendaftaran baru per hari, dua pekan terakhir.
     *
     * Dikelompokkan di PHP, bukan lewat fungsi tanggal basis data.
     * SQLite di mesin pengembang dan MariaDB di produksi menamai fungsi
     * itu berbeda, dan grafik yang hanya hidup di satu tempat lebih
     * buruk daripada tidak ada grafik sama sekali.
     *
     * Hari tanpa pendaftaran tetap muncul sebagai nol — grafik yang
     * melompati hari kosong membuat garisnya berbohong.
     *
     * @return list<array{date: string, label: string, count: int}>
     */
    private function pendaftaranHarian(): array
    {
        $sejak = today()->subDays(self::HARI_GRAFIK - 1);

        $perHari = Enrollment::query()
            ->where('created_at', '>=', $sejak)
            ->get(['created_at'])
            ->countBy(fn (Enrollment $enrollment): string => $enrollment->created_at?->toDateString() ?? '');

        $deret = collect(range(0, self::HARI_GRAFIK - 1))
            ->map(function (int $offset) use ($sejak, $perHari): array {
                $tanggal = $sejak->copy()->addDays($offset);
                $kunci = $tanggal->toDateString();

                return [
                    'date' => $kunci,
                    'label' => $tanggal->translatedFormat('j/n'),
                    'count' => (int) ($perHari[$kunci] ?? 0),
                ];
            })
            ->all();

        return array_values($deret);
    }

    /**
     * Sebaran pendaftaran menurut status, untuk melihat di tahap mana
     * orang paling banyak tertahan.
     *
     * @return list<array{status: string, label: string, count: int}>
     */
    private function komposisiStatus(): array
    {
        $jumlah = Enrollment::query()
            ->get(['status'])
            ->countBy(fn (Enrollment $enrollment): string => $enrollment->status->value);

        $komposisi = collect(EnrollmentStatus::cases())
            ->map(fn (EnrollmentStatus $status): array => [
                'status' => $status->value,
                'label' => $status->label(),
                'count' => (int) ($jumlah[$status->value] ?? 0),
            ])
            ->filter(fn (array $baris): bool => $baris['count'] > 0)
            ->all();

        return array_values($komposisi);
    }

    /**
     * Jejak tindakan terakhir di area kerja.
     *
     * @return list<array{id: int, actor: string|null, description: string|null, action: string, at: string|null}>
     */
    private function aktivitas(): array
    {
        $logs = ActivityLog::query()
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'actor' => $log->actor_name,
                'description' => $log->description,
                'action' => $log->action,
                'at' => $log->created_at?->diffForHumans(),
            ])
            ->all();

        return array_values($logs);
    }
}
