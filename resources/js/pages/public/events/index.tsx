import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowRight, CalendarDays, MapPin, Ticket } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import { MediaImage } from '@/components/public/media-image';
import { Pagination } from '@/components/public/pagination';
import PublicLayout from '@/layouts/public-layout';
import { formatRupiah } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index, show } from '@/routes/events';
import type { CompanyInfo, Paginated } from '@/types/public';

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
    const { t } = useTranslation();

    const seatNote =
        event.seatsLeft === null
            ? t('event.seats_unlimited')
            : event.seatsLeft === 0
              ? t('format.seats_full')
              : t('format.seats_left', { count: event.seatsLeft });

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
                        <dt className="sr-only">{t('event.time')}</dt>
                        <dd>{event.startsAtLabel} WIB</dd>
                    </div>
                    <div className="flex items-center gap-2">
                        <MapPin
                            className="size-3.5 shrink-0 text-kita-green-600"
                            aria-hidden
                        />
                        <dt className="sr-only">{t('common.location')}</dt>
                        <dd className="truncate">
                            {event.locationName ?? t('common.online')}
                        </dd>
                    </div>
                    <div className="flex items-center gap-2">
                        <Ticket
                            className="size-3.5 shrink-0 text-kita-green-600"
                            aria-hidden
                        />
                        <dt className="sr-only">{t('event.quota')}</dt>
                        <dd>{seatNote}</dd>
                    </div>
                </dl>

                <div className="mt-auto flex items-end justify-between gap-3 pt-5">
                    <p className="text-base font-extrabold text-kita-navy-900">
                        {event.isFree
                            ? t('event.free')
                            : formatRupiah(event.price)}
                    </p>

                    <Link
                        href={show(event.slug)}
                        className="flex items-center gap-1.5 rounded-full bg-kita-green-500 px-4 py-2 text-xs font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                    >
                        {event.acceptsRegistration
                            ? t('common.register')
                            : t('common.detail')}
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
    const { t } = useTranslation();
    const { company } = usePage<{ company: CompanyInfo }>().props;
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
            <Head
                title={
                    showArchive ? t('event.head_archive') : t('event.heading')
                }
            />

            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        {showArchive
                            ? t('event.archive_heading')
                            : t('event.heading')}
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm text-white/70">
                        {t('event.lead', {
                            company: company?.legalName ?? '',
                        })}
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
                        aria-label={t('event.filter_type')}
                        className="h-9 rounded-md border border-kita-navy-200 bg-transparent px-3 text-sm"
                    >
                        <option value="">{t('event.all_types')}</option>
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
                            {t('event.upcoming')}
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
                            {t('event.archive')}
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
                                    ? t('event.empty_archive_title')
                                    : t('event.empty_title')
                            }
                            description={t('event.empty_description')}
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
