import { Head, Link } from '@inertiajs/react';
import { CalendarDays, CheckCircle2, MapPin, Video } from 'lucide-react';
import PublicLayout from '@/layouts/public-layout';
import { useTranslation } from '@/lib/i18n';
import { show } from '@/routes/events';

interface Props {
    ticket: {
        code: string;
        name: string;
        statusLabel: string;
        isValid: boolean;
        invalidReason: string | null;
        checkedInLabel: string | null;
        qrUrl: string;
    };
    event: {
        title: string;
        slug: string;
        typeLabel: string;
        deliveryLabel: string;
        startsAtLabel: string;
        endsTimeLabel: string;
        locationName: string | null;
        address: string | null;
        mapsUrl: string | null;
        onlineUrl: string | null;
        statusLabel: string;
    };
}

export default function EventTicket({ ticket, event }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('ticket.head_title', { event: event.title })} />

            <div className="mx-auto max-w-xl px-4 py-12">
                <div className="overflow-hidden rounded-2xl border border-kita-navy-100">
                    <div className="bg-kita-navy-950 px-6 py-5 text-white">
                        <p className="text-[11px] font-semibold tracking-wide text-kita-green-500 uppercase">
                            {t('ticket.eyebrow', { type: event.typeLabel })}
                        </p>
                        <h1 className="mt-1 text-xl font-bold">
                            {event.title}
                        </h1>
                    </div>

                    {ticket.invalidReason && (
                        <p className="bg-rose-50 px-6 py-3 text-sm font-medium text-rose-800">
                            {ticket.invalidReason}
                        </p>
                    )}

                    {ticket.checkedInLabel && (
                        <p className="text-kita-green-900 flex items-center gap-2 bg-kita-green-100 px-6 py-3 text-sm font-medium">
                            <CheckCircle2 className="size-4" aria-hidden />
                            {t('ticket.checked_in', {
                                time: ticket.checkedInLabel,
                            })}
                        </p>
                    )}

                    <div className="px-6 py-6 text-center">
                        {ticket.isValid ? (
                            <>
                                <img
                                    src={ticket.qrUrl}
                                    alt={t('ticket.qr_alt', {
                                        code: ticket.code,
                                    })}
                                    width={220}
                                    height={220}
                                    className="mx-auto size-[220px]"
                                />
                                <p className="mt-3 font-mono text-sm tracking-widest text-kita-navy-900">
                                    {ticket.code}
                                </p>
                                <p className="mt-1 text-xs text-kita-navy-500">
                                    {t('ticket.show_at_desk')}
                                </p>
                            </>
                        ) : (
                            <p className="py-10 text-sm text-kita-navy-500">
                                {t('ticket.qr_hidden')}
                            </p>
                        )}
                    </div>

                    <dl className="border-t border-kita-navy-100 px-6 py-5 text-sm">
                        <div className="flex justify-between gap-4 py-2">
                            <dt className="text-kita-navy-500">
                                {t('ticket.holder')}
                            </dt>
                            <dd className="font-medium text-kita-navy-900">
                                {ticket.name}
                            </dd>
                        </div>
                        <div className="flex items-start justify-between gap-4 py-2">
                            <dt className="flex items-center gap-1.5 text-kita-navy-500">
                                <CalendarDays className="size-4" aria-hidden />
                                {t('event.time')}
                            </dt>
                            <dd className="text-right font-medium text-kita-navy-900">
                                {event.startsAtLabel} – {event.endsTimeLabel}{' '}
                                WIB
                            </dd>
                        </div>
                        <div className="flex items-start justify-between gap-4 py-2">
                            <dt className="flex items-center gap-1.5 text-kita-navy-500">
                                {event.onlineUrl ? (
                                    <Video className="size-4" aria-hidden />
                                ) : (
                                    <MapPin className="size-4" aria-hidden />
                                )}
                                {t('common.location')}
                            </dt>
                            <dd className="text-right font-medium text-kita-navy-900">
                                {event.locationName ?? event.deliveryLabel}
                                {event.address && (
                                    <span className="block text-xs font-normal text-kita-navy-500">
                                        {event.address}
                                    </span>
                                )}
                                {event.mapsUrl && (
                                    <a
                                        href={event.mapsUrl}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="block text-xs font-normal text-kita-green-700 underline"
                                    >
                                        {t('event.open_map')}
                                    </a>
                                )}
                                {event.onlineUrl && (
                                    <a
                                        href={event.onlineUrl}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="block text-xs font-normal text-kita-green-700 underline"
                                    >
                                        {t('ticket.enter_online')}
                                    </a>
                                )}
                            </dd>
                        </div>
                    </dl>
                </div>

                <Link
                    href={show(event.slug)}
                    className="mt-6 inline-block text-sm text-kita-navy-600 underline"
                >
                    {t('ticket.see_event')}
                </Link>
            </div>
        </>
    );
}

EventTicket.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
