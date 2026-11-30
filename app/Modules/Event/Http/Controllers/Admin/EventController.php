<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Http\Controllers\Admin;

use App\Modules\Catalog\Enums\DeliveryMode;
use App\Modules\Event\Enums\EventStatus;
use App\Modules\Event\Enums\EventType;
use App\Modules\Event\Http\Requests\StoreEventRequest;
use App\Modules\Event\Models\Event;
use App\Modules\Platform\Contracts\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

class EventController
{
    public function __construct(private readonly MediaStorage $uploader) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Event::class);

        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:20'],
            'cari' => ['nullable', 'string', 'max:120'],
        ]);

        return inertia('admin/events/index', [
            'events' => Event::query()
                ->withCount([
                    'registrations as seats_taken' => fn ($q) => $q->occupyingSeat(),
                    'registrations as attended_count' => fn ($q) => $q->whereNotNull('checked_in_at'),
                    'registrations as registration_count',
                ])
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->when($filters['cari'] ?? null, fn ($q, $term) => $q->where('title', 'like', cari_like($term)))
                ->orderByDesc('starts_at')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Event $event): array => [
                    'id' => $event->id,
                    'title' => $event->title,
                    'slug' => $event->slug,
                    'typeLabel' => $event->type->label(),
                    'startsAtLabel' => $event->starts_at->translatedFormat('d M Y · H:i'),
                    'status' => $event->status->value,
                    'statusLabel' => $event->status->label(),
                    'isFree' => $event->isFree(),
                    'price' => $event->price,
                    'quota' => $event->quota,
                    'seatsTaken' => $event->seats_taken,
                    'attendedCount' => $event->attended_count,
                    /*
                     * Memakai hitungan seluruh pendaftar, bukan yang
                     * menempati kuota. Harus sama persis dengan
                     * EventPolicy::delete() — kalau tidak, tombolnya
                     * tampil lalu menabrak 403.
                     */
                    'canDelete' => $event->registration_count === 0,
                ]),
            'statuses' => $this->statusOptions(),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Event::class);

        return inertia('admin/events/form', $this->formOptions() + ['event' => null]);
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        $event = Event::create(
            $this->withCover($request, null) + ['created_by' => $request->user()->id],
        );

        return to_route('admin.events.registrants', $event)
            ->with('success', 'Acara berhasil dibuat.');
    }

    public function edit(Event $event): Response
    {
        Gate::authorize('update', $event);

        return inertia('admin/events/form', $this->formOptions() + [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'type' => $event->type->value,
                'description' => $event->description,
                'delivery_mode' => $event->delivery_mode->value,
                'location_name' => $event->location_name,
                'address' => $event->address,
                'maps_url' => $event->maps_url,
                'online_url' => $event->online_url,
                'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
                'ends_at' => $event->ends_at->format('Y-m-d\TH:i'),
                'registration_closes_at' => $event->registration_closes_at?->format('Y-m-d\TH:i'),
                'quota' => $event->quota,
                'price' => $event->price,
                'speakers' => $event->speakers ?? [],
                'status' => $event->status->value,
                'meta_title' => $event->meta_title,
                'meta_description' => $event->meta_description,
                'cover_path' => $event->cover_path,
            ],
        ]);
    }

    public function update(StoreEventRequest $request, Event $event): RedirectResponse
    {
        $event->update($this->withCover($request, $event));

        return to_route('admin.events.index')->with('success', 'Acara berhasil diperbarui.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $event->delete();

        return to_route('admin.events.index')->with('success', 'Acara diarsipkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function withCover(StoreEventRequest $request, ?Event $event): array
    {
        $data = $request->validated();
        unset($data['cover']);

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $this->uploader->replace(
                $event?->cover_path,
                $request->file('cover'),
                'acara/sampul',
            );
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'types' => array_map(
                fn (EventType $type): array => ['value' => $type->value, 'label' => $type->label()],
                EventType::cases(),
            ),
            'deliveryModes' => array_map(
                fn (DeliveryMode $mode): array => ['value' => $mode->value, 'label' => $mode->label()],
                DeliveryMode::cases(),
            ),
            'statuses' => $this->statusOptions(),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        return array_map(
            fn (EventStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
            EventStatus::cases(),
        );
    }
}
