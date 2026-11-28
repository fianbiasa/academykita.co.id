<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Corporate\Http\Controllers\Admin;

use App\Modules\Corporate\Enums\InquiryStatus;
use App\Modules\Corporate\Models\CorporateInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Inertia\Response;

class CorporateInquiryController
{
    public function index(Request $request): Response
    {
        return inertia('admin/inquiries/index', [
            'inquiries' => CorporateInquiry::query()
                ->with(['scheme:id,name', 'handler:id,name'])
                ->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString()
                ->through(fn (CorporateInquiry $inquiry): array => [
                    'id' => $inquiry->id,
                    'companyName' => $inquiry->company_name,
                    'contactName' => $inquiry->contact_name,
                    'contactEmail' => $inquiry->contact_email,
                    'contactPhone' => $inquiry->contact_phone,
                    'schemeName' => $inquiry->scheme?->name,
                    'participantCount' => $inquiry->participant_count,
                    'preferredStartDate' => $inquiry->preferred_start_date?->toDateString(),
                    'message' => $inquiry->message,
                    'status' => $inquiry->status->value,
                    'statusLabel' => $inquiry->status->label(),
                    'quotedAmount' => $inquiry->quoted_amount,
                    'handlerName' => $inquiry->handler?->name,
                    'createdAt' => $inquiry->created_at?->toDateString(),
                ]),
            'statuses' => array_map(
                fn (InquiryStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                InquiryStatus::cases(),
            ),
            'filters' => ['status' => $request->string('status')->toString()],
        ]);
    }

    public function update(Request $request, CorporateInquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', new Enum(InquiryStatus::class)],
            'quoted_amount' => ['nullable', 'numeric', 'min:0'],
            'lost_reason' => ['nullable', 'string', 'max:250', 'required_if:status,lost'],
        ], [], [
            'status' => 'status',
            'quoted_amount' => 'nilai penawaran',
            'lost_reason' => 'alasan batal',
        ]);

        $inquiry->update($validated + [
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]);

        return back()->with('success', 'Permintaan korporat diperbarui.');
    }
}
