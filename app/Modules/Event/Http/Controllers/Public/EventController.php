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
use App\Modules\Shared\Models\User;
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
                title: $showArchive ? __('ui.seo.events.archive_title') : __('ui.seo.events.title'),
                description: __('ui.seo.events.description', ['company' => setting('company.legal_name')]),
                breadcrumbs: [__('ui.footer.events') => route('events.index')],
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

    public function show(Request $request, Event $event): Response
    {
        abort_unless($event->status->isPublic(), 404);

        $event->loadCount(['registrations as seats_taken' => fn ($q) => $q->occupyingSeat()]);

        return inertia('public/events/show', [
            'seo' => PageMeta::make(
                title: $event->meta_title ?? $event->title,
                description: $event->meta_description ?? str($event->description ?? '')->stripTags()->limit(160)->value(),
                image: media_url($event->cover_path),
                type: 'article',
                breadcrumbs: [
                    __('ui.footer.events') => route('events.index'),
                    $event->title => route('events.show', $event),
                ],
                schema: $this->schema($event),
            ),
            'event' => $this->detail($event),
            'canRegister' => $event->acceptsRegistration(),
            'pendaftar' => $this->prefilled($request->user()),
        ]);
    }

    /**
     * Isian awal formulir pendaftaran bagi yang sudah masuk.
     *
     * Hanya nilai awal, bukan nilai terkunci: seseorang boleh
     * mendaftarkan dirinya dengan email kantor yang berbeda dari email
     * akunnya, dan jabatannya pada hari itu boleh berbeda dari yang
     * tertulis di profil. Yang disimpan tetap apa yang dikirim formulir.
     *
     * Jabatan diambil dari profil peserta lebih dulu — itu yang diisi
     * dan diperbarui sendiri oleh yang bersangkutan — dan kolom pada
     * akun hanya menjadi cadangan, sebab yang mengisinya adalah staf.
     *
     * @return array{name: string, email: string, phone: string, company_name: string, job_title: string}|null
     */
    private function prefilled(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        $profile = $user->participantProfile;

        return [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? '',
            'company_name' => $profile->company_name ?? '',
            'job_title' => $profile->job_title ?? $user->job_title ?? '',
        ];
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
             * diformat peramban. Peramban memformat menurut zona waktu
             * pembacanya sendiri, sehingga seminar pukul 09:00 WIB akan
             * tampil sebagai 11:00 di layar orang yang sedang di Jayapura
             * — padahal yang dimaksud tetap pukul sembilan di Yogyakarta.
             */
            'startsAtLabel' => $event->starts_at->translatedFormat('l, d F Y · H:i'),
            'startsDateLabel' => $event->starts_at->translatedFormat('l, d F Y'),
            'startsTimeLabel' => $event->starts_at->format('H:i'),
            'endsTimeLabel' => $event->ends_at->format('H:i'),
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
            'registrationClosesLabel' => $event->registration_closes_at
                ?->translatedFormat('l, d F Y · H:i'),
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
        $organizerName = (string) setting('company.name', 'Kompetensi Indonesia Training Academy');

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event->title,
            'startDate' => $event->starts_at->toIso8601String(),
            'endDate' => $event->ends_at->toIso8601String(),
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
                'name' => $organizerName,
                'url' => route('home'),
            ],
            'performer' => $this->performers($event, $organizerName),
            'url' => route('events.show', $event),
        ];

        $schema['description'] = $this->schemaDescription($event);

        /*
         * Gambar tidak pernah dibiarkan kosong. Acara tanpa sampul tetap
         * memakai gambar bawaan situs, sebab Search Console menghitung
         * `image` yang hilang sebagai cacat pada SETIAP halaman acara —
         * dan hasil pencarian tanpa gambar kalah mencolok dari yang
         * memilikinya.
         */
        $image = PageMeta::imageUrl(media_url($event->cover_path));

        if ($image !== null) {
            $schema['image'] = $image;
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

        $validThrough = $event->registration_closes_at ?? $event->starts_at;

        $schema['offers'] = [
            '@type' => 'Offer',
            'price' => $event->isFree() ? '0' : (string) (int) round((float) $event->price),
            'priceCurrency' => 'IDR',
            'availability' => $event->acceptsRegistration()
                ? 'https://schema.org/InStock'
                : 'https://schema.org/SoldOut',
            'url' => route('events.show', $event),
            /*
             * Pendaftaran dibuka sejak acaranya terbit; tidak ada kolom
             * terpisah untuk itu, dan waktu pembuatan barisnya adalah
             * satu-satunya penanda yang tersedia. Dijepit agar tidak
             * pernah melewati validThrough — acara yang dimasukkan
             * belakangan untuk mengarsipkan kegiatan lampau akan
             * menghasilkan rentang terbalik yang ditolak Google.
             */
            'validFrom' => $validThrough->min($event->created_at ?? $validThrough)->toIso8601String(),
            'validThrough' => $validThrough->toIso8601String(),
        ];

        return $schema;
    }

    /**
     * Pengisi acara.
     *
     * Pembicara yang terdaftar menjadi Person. Tanpa pembicara — rapat
     * terbuka, gathering, kunjungan industri — yang tampil adalah
     * penyelenggaranya sendiri, sebab `performer` yang kosong dihitung
     * Google sebagai field yang hilang, sedangkan nama orang tidak boleh
     * dikarang.
     *
     * @return list<array<string, string>>
     */
    private function performers(Event $event, string $organizerName): array
    {
        $speakers = [];

        foreach ($event->speakers ?? [] as $speaker) {
            $name = trim((string) ($speaker['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $person = ['@type' => 'Person', 'name' => $name];
            $jobTitle = trim((string) ($speaker['title'] ?? ''));

            if ($jobTitle !== '') {
                $person['jobTitle'] = $jobTitle;
            }

            $speakers[] = $person;
        }

        return $speakers === []
            ? [['@type' => 'Organization', 'name' => $organizerName, 'url' => route('home')]]
            : $speakers;
    }

    /**
     * Deskripsi untuk structured data.
     *
     * Urutannya: uraian acara, lalu meta description yang ditulis staf,
     * lalu kalimat yang dirakit dari jenis, tanggal, dan penyelenggara.
     * Cadangan terakhir itu ada supaya acara yang dibuat terburu-buru —
     * judul dan jadwal saja — tetap terbit dengan deskripsi, bukan
     * menambah satu cacat lagi di Search Console.
     */
    private function schemaDescription(Event $event): string
    {
        foreach ([$event->description, $event->meta_description] as $candidate) {
            $text = str((string) $candidate)->stripTags()->squish()->value();

            if ($text !== '') {
                return str($text)->limit(300)->value();
            }
        }

        return __('ui.seo.events.item_fallback_description', [
            'type' => $event->type->label(),
            'title' => $event->title,
            'company' => (string) setting('company.name', config('app.name')),
            'date' => $event->starts_at->translatedFormat('d F Y'),
        ]);
    }
}
