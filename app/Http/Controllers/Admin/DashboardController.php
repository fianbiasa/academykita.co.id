<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Admin;

use App\Modules\Catalog\Models\TrainingScheme;
use App\Modules\Content\Enums\MessageStatus;
use App\Modules\Content\Models\ContactMessage;
use App\Modules\Content\Models\Post;
use App\Modules\Corporate\Models\CorporateInquiry;
use App\Modules\Scheduling\Enums\BatchStatus;
use App\Modules\Scheduling\Models\Batch;
use Inertia\Response;

/**
 * Ringkasan operasional harian untuk Staf dan Owner.
 *
 * Memadukan beberapa modul, sehingga tinggal di composition root.
 */
class DashboardController
{
    public function __invoke(): Response
    {
        return inertia('admin/dashboard', [
            'stats' => [
                'openBatches' => Batch::where('status', BatchStatus::Open->value)->count(),
                'runningBatches' => Batch::where('status', BatchStatus::Running->value)->count(),
                'newInquiries' => CorporateInquiry::where('status', 'new')->count(),
                'newMessages' => ContactMessage::where('status', MessageStatus::New->value)->count(),
                'publishedSchemes' => TrainingScheme::published()->count(),
                'draftPosts' => Post::where('status', 'draft')->count(),
            ],
            'startingSoon' => Batch::query()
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
                ->all(),
            'underMinimum' => Batch::query()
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
                ->all(),
            'recentInquiries' => CorporateInquiry::query()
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
                ->all(),
        ]);
    }
}
