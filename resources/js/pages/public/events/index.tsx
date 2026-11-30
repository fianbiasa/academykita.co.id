import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, CalendarDays, MapPin, Ticket } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import { MediaImage } from '@/components/public/media-image';
import { Pagination } from '@/components/public/pagination';
import PublicLayout from '@/layouts/public-layout';
import { formatRupiah } from '@/lib/format';
import { index, show } from '@/routes/events';
import type { Paginated } from '@/types/public';

interface EventCard {
    title: string;
    slug: string;
    typeLabel: string;
    deliveryLabel: string;
    locationName: string | null;
    coverPath: string | null;
    startsAtLabel: string;
    startsDateLabel: string;
    startsTimeLabel: string;
    endsTimeLabel: string;
    isFree: boolean;
    price: string;
    seatsLeft: number | null;
    statusLabel: string;
    acceptsRegistration: boolean;
}

interface Props {
    events: Paginated<EventCard>;
    types: { value: string; label: string }[];
    filters: { jenis?: string | null; arsip?: string | null };
    showArchive: boolean;
}

function Card({ event }: { event: EventCard }) {
    const seatNote =
        event.seatsLeft === null
            ? 'Kuota tidak dibatasi'
            : event.seatsLeft === 0
              ? 'Kuota penuh'
              : `Sisa ${event.seatsLeft} kursi`;

    return (
        <article className="group flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-kita-navy-100 transition-shadow hover:shadow-xl">
            <MediaImage
                path={event.coverPath}
                alt={event.title}
                width={640}
                height={360}
                className="aspect-video w-full object-cover"
                fallback="bg-kita-navy-100"
            />

            <div className="flex flex-1 flex-col p-5">
                <div className="flex flex-wrap items-center gap-2">
                    <span className="rounded-full bg-kita-green-100 px-3 py-1 text-[11px] font-bold text-kita-green-700">
                        {event.typeLabel}
                    </span>
                    <span className="rounded-full bg-kita-navy-100 px-3 py-1 text-[11px] font-bold text-kita-navy-500">
                        {event.deliveryLabel}
                    </span>
                    {!event.acceptsRegistration && (
                        <span className="rounded-full bg-amber-100 px-3 py-1 text-[11px] font-bold text-amber-800">
                            {event.statusLabel}
                        </span>
                    )}
                </div>

                <h3 className="mt-3 text-base leading-snug font-bold text-kita-navy-900 group-hover:text-kita-green-700">
                    <Link href={show(event.slug)}>{event.title}</Link>
                </h3>

                <dl className="mt-3 space-y-1.5 text-xs text-kita-navy-500">
                    <div className="flex items-start gap-2">
                        <CalendarDays
                            className="mt-0.5 size-3.5 shrink-0 text-kita-green-600"
                            aria-hidden
                        />
                        <dt className="sr-only">Waktu</dt>
                        <dd>{event.startsAtLabel} WIB</dd>
                    </div>
                    <div className="flex items-center gap-2">
                        <MapPin
                            className="size-3.5 shrink-0 text-kita-green-600"
                            aria-hidden
                        />
                        <dt className="sr-only">Lokasi</dt>
                        <dd className="truncate">
                            {event.locationName ?? 'Daring'}
                        </dd>
                    </div>
                    <div className="flex items-center gap-2">
                        <Ticket
                            className="size-3.5 shrink-0 text-kita-green-600"
                            aria-hidden
                        />
                        <dt className="sr-only">Kuota</dt>
                        <dd>{seatNote}</dd>
                    </div>
                </dl>

                <div className="mt-auto flex items-end justify-between gap-3 pt-5">
                    <p className="text-base font-extrabold text-kita-navy-900">
                        {event.isFree ? 'Gratis' : formatRupiah(event.price)}
                    </p>

                    <Link
                        href={show(event.slug)}
                        className="flex items-center gap-1.5 rounded-full bg-kita-green-500 px-4 py-2 text-xs font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                    >
                        {event.acceptsRegistration ? 'Daftar' : 'Detail'}
                        <ArrowRight className="size-3.5" aria-hidden />
                    </Link>
                </div>
            </div>
        </article>
    );
}

export default function EventIndex({
    events,
    types,
    filters,
    showArchive,
}: Props) {
    const apply = (next: Record<string, string | undefined>) =>
        router.get(
            index().url,
            {
                jenis: filters.jenis ?? undefined,
                arsip: filters.arsip ?? undefined,
                ...next,
                page: undefined,
            },
            { preserveState: true, replace: true },
        );

    return (
        <>
            <Head title={showArchive ? 'Arsip Event' : 'Seminar & Event'} />

            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        {showArchive
                            ? 'Arsip Seminar & Event'
                            : 'Seminar & Event'}
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm text-white/70">
                        Seminar, workshop, webinar, dan gathering K3 yang
                        diselenggarakan Kompetensi Indonesia Training Academy.
                    </p>
                </div>
            </div>

            <div className="mx-auto max-w-6xl px-4 py-12">
                <div className="flex flex-wrap items-center gap-3">
                    <select
                        value={filters.jenis ?? ''}
                        onChange={(event) =>
                            apply({ jenis: event.target.value || undefined })
                        }
                        aria-label="Saring berdasarkan jenis acara"
                        className="h-9 rounded-md border border-kita-navy-200 bg-transparent px-3 text-sm"
                    >
                        <option value="">Semua jenis</option>
                        {types.map((type) => (
                            <option key={type.value} value={type.value}>
                                {type.label}
                            </option>
                        ))}
                    </select>

                    <div className="flex overflow-hidden rounded-md border border-kita-navy-200 text-sm">
                        <button
                            type="button"
                            onClick={() => apply({ arsip: undefined })}
                            className={
                                showArchive
                                    ? 'px-4 py-1.5 text-kita-navy-500'
                                    : 'bg-kita-navy-950 px-4 py-1.5 font-medium text-white'
                            }
                        >
                            Mendatang
                        </button>
                        <button
                            type="button"
                            onClick={() => apply({ arsip: '1' })}
                            className={
                                showArchive
                                    ? 'bg-kita-navy-950 px-4 py-1.5 font-medium text-white'
                                    : 'px-4 py-1.5 text-kita-navy-500'
                            }
                        >
                            Arsip
                        </button>
                    </div>
                </div>

                {events.data.length > 0 ? (
                    <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {events.data.map((event) => (
                            <Card key={event.slug} event={event} />
                        ))}
                    </div>
                ) : (
                    <div className="mt-8">
                        <EmptyState
                            title={
                                showArchive
                                    ? 'Belum ada acara di arsip'
                                    : 'Belum ada acara terjadwal'
                            }
                            description="Ikuti kanal resmi KITA untuk kabar seminar dan workshop berikutnya."
                        />
                    </div>
                )}

                <Pagination meta={events} />
            </div>
        </>
    );
}

EventIndex.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
