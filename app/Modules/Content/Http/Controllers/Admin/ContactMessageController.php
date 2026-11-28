<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Modules\Content\Enums\MessageStatus;
use App\Modules\Content\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Inertia\Response;

class ContactMessageController
{
    public function index(Request $request): Response
    {
        return inertia('admin/messages/index', [
            'messages' => ContactMessage::query()
                ->with('handler:id,name')
                ->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString()
                ->through(fn (ContactMessage $message): array => [
                    'id' => $message->id,
                    'name' => $message->name,
                    'email' => $message->email,
                    'phone' => $message->phone,
                    'subject' => $message->subject,
                    'message' => $message->message,
                    'status' => $message->status->value,
                    'statusLabel' => $message->status->label(),
                    'handlerName' => $message->handler?->name,
                    'createdAt' => $message->created_at?->toDateTimeString(),
                ]),
            'statuses' => array_map(
                fn (MessageStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                MessageStatus::cases(),
            ),
            'filters' => ['status' => $request->string('status')->toString()],
        ]);
    }

    public function update(Request $request, ContactMessage $message): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', new Enum(MessageStatus::class)],
        ]);

        $message->update([
            'status' => $validated['status'],
            'handled_by' => $request->user()->id,
            'replied_at' => $validated['status'] === MessageStatus::Replied->value ? now() : $message->replied_at,
        ]);

        return back()->with('success', 'Status pesan diperbarui.');
    }
}
