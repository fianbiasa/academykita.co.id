<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Http\Controllers\Public;

use App\Modules\Event\Enums\EventType;
use App\Modules\Event\Models\Event;
use App\Modules\Platform\Support\PageMeta;
use Illuminate\Http\Request;
use Inertia\Response;

class EventController
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'jenis' => ['nullable', 'in:seminar,workshop,webinar,gathering'],
            'arsip' => ['nullable', 'in:1'],
        ]);

        $showArchive = ($filters['arsip'] ?? null) === '1';

        $events = Event::publiclyVisible()
            ->when($showArchive, fn ($q) => $q->past(), fn ($q) => $q->upcoming())
            ->when($filters['jenis'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->withCount(['registrations as seats_taken' => fn ($q) => $q->occupyingSeat()])
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Event $event): array => $this->card($event));

        return inertia('public/events/index', [
            'seo' => PageMeta::make(
                title: $showArchive ? 'Arsip Seminar & Event' : 'Seminar & Event',
                description: 'Seminar, workshop, webinar, dan gathering K3 yang diselenggarakan Kompetensi Indonesia Training Academy.',
                breadcrumbs: ['Seminar & Event' => route('events.index')],
            ),
            'events' => $events,
            'types' => array_map(
                fn (EventType $type): array => ['value' => $type->value, 'label' => $type->label()],
                EventType::cases(),
            ),
            'filters' => $filters + ['jenis' => null, 'arsip' => null],
            'showArchive' => $showArchive,
        ]);
    }

    public function show(Event $event): Response
    {
        abort_unless($event->status->isPublic(), 404);

        $event->loadCount(['registrations as seats_taken' => fn ($q) => $q->occupyingSeat()]);

        return inertia('public/events/show', [
            'seo' => PageMeta::make(
                title: $event->meta_title ?? $event->title,
                description: $event->meta_description ?? str($event->description ?? '')->stripTags()->limit(160)->value(),
                image: $event->cover_path,
                type: 'article',
                breadcrumbs: [
                    'Seminar & Event' => route('events.index'),
                    $event->title => route('events.show', $event),
                ],
                schema: $this->schema($event),
            ),
            'event' => $this->detail($event),
            'canRegister' => $event->acceptsRegistration(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function card(Event $event): array
    {
        return [
            'title' => $event->title,
            'slug' => $event->slug,
            'typeLabel' => $event->type->label(),
            'deliveryLabel' => $event->delivery_mode->label(),
            'locationName' => $event->location_name,
            'coverPath' => $event->cover_path,
            /*
             * Label diformat di server, bukan dikirim sebagai ISO untuk
             * diformat peramban: aplikasi berjalan pada UTC sementara jam
             * yang diketik staf adalah WIB, sehingga peramban akan
             * menggeser acara pukul 09:00 menjadi 16:00. Lihat
             * Event::TIMEZONE.
             */
            'startsAtLabel' => $event->formatted('starts_at'),
            'startsDateLabel' => $event->formatted('starts_at', 'l, d F Y'),
            'startsTimeLabel' => $event->formatted('starts_at', 'H:i'),
            'endsTimeLabel' => $event->formatted('ends_at', 'H:i'),
            'isFree' => $event->isFree(),
            'price' => $event->price,
            'seatsLeft' => $event->seatsLeft(),
            'statusLabel' => $event->status->label(),
            'acceptsRegistration' => $event->acceptsRegistration(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Event $event): array
    {
        return $this->card($event) + [
            'description' => $event->description,
            'address' => $event->address,
            'mapsUrl' => $event->maps_url,
            /*
             * Tautan ruang daring TIDAK dikirim ke halaman publik.
             * Siapa pun yang membuka halaman ini akan ikut mendapatkannya,
             * termasuk yang tidak mendaftar — tautannya menyusul lewat
             * e-tiket.
             */
            'isOnline' => $event->delivery_mode->value !== 'offline',
            'registrationClosesLabel' => $event->registration_closes_at === null
                ? null
                : $event->formatted('registration_closes_at'),
            'speakers' => $event->speakers ?? [],
        ];
    }

    /**
     * Structured data schema.org/Event.
     *
     * @return array<string, mixed>
     */
    private function schema(Event $event): array
    {
        $isOnline = $event->delivery_mode->value === 'online';

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event->title,
            // schema.org menuntut ISO 8601 ber-offset benar, bukan UTC.
            'startDate' => $event->wallClock('starts_at')->toIso8601String(),
            'endDate' => $event->wallClock('ends_at')->toIso8601String(),
            'eventStatus' => $event->status->value === 'cancelled'
                ? 'https://schema.org/EventCancelled'
                : 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => match ($event->delivery_mode->value) {
                'online' => 'https://schema.org/OnlineEventAttendanceMode',
                'hybrid' => 'https://schema.org/MixedEventAttendanceMode',
                default => 'https://schema.org/OfflineEventAttendanceMode',
            },
            'organizer' => [
                '@type' => 'Organization',
                'name' => (string) setting('company.name', 'Kompetensi Indonesia Training Academy'),
                'url' => route('home'),
            ],
            'url' => route('events.show', $event),
        ];

        if ($event->description !== null) {
            $schema['description'] = str($event->description)->stripTags()->limit(300)->value();
        }

        /*
         * Google menolak Event tanpa lokasi. Acara daring memakai
         * VirtualLocation, tetapi URL-nya tetap halaman acaranya sendiri —
         * tautan ruang pertemuan hanya milik pendaftar.
         */
        $schema['location'] = $isOnline
            ? ['@type' => 'VirtualLocation', 'url' => route('events.show', $event)]
            : [
                '@type' => 'Place',
                'name' => $event->location_name ?? (string) setting('company.name', 'KITA'),
                'address' => $event->address ?? (string) setting('contact.address', ''),
            ];

        $schema['offers'] = [
            '@type' => 'Offer',
            'price' => $event->isFree() ? '0' : (string) (int) round((float) $event->price),
            'priceCurrency' => 'IDR',
            'availability' => $event->acceptsRegistration()
                ? 'https://schema.org/InStock'
                : 'https://schema.org/SoldOut',
            'url' => route('events.show', $event),
            'validThrough' => $event
                ->wallClock($event->registration_closes_at === null ? 'starts_at' : 'registration_closes_at')
                ->toIso8601String(),
        ];

        return $schema;
    }
}
