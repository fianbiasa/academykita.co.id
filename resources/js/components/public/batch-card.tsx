import { Link } from '@inertiajs/react';
import { ArrowRight, CalendarDays, MapPin } from 'lucide-react';
import { formatDateRange, formatRupiah, seatLabel } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { show } from '@/routes/batches';
import type { BatchCard as BatchCardData } from '@/types/public';

export function BatchCard({ batch }: { batch: BatchCardData }) {
    const { t } = useTranslation();
    const urgent = batch.seatsLeft > 0 && batch.seatsLeft <= 3;
    const full = batch.seatsLeft === 0;

    return (
        <article className="group flex flex-col rounded-2xl bg-white p-5 shadow-sm ring-1 ring-kita-navy-100 transition-shadow hover:shadow-xl">
            <span
                className={
                    full
                        ? 'inline-block self-start rounded-full bg-kita-navy-100 px-3 py-1 text-[11px] font-bold text-kita-navy-500'
                        : urgent
                          ? 'inline-block self-start rounded-full bg-amber-100 px-3 py-1 text-[11px] font-bold text-amber-800'
                          : 'inline-block self-start rounded-full bg-kita-green-100 px-3 py-1 text-[11px] font-bold text-kita-green-700'
                }
            >
                {seatLabel(batch.seatsLeft, batch.quota)}
            </span>

            <h3 className="mt-3 text-base leading-snug font-bold text-kita-navy-900 group-hover:text-kita-green-700">
                <Link href={show(batch.code)}>{batch.schemeName}</Link>
            </h3>

            <dl className="mt-3 space-y-1.5 text-xs text-kita-navy-500">
                <div className="flex items-center gap-2">
                    <CalendarDays
                        className="size-3.5 shrink-0 text-kita-green-600"
                        aria-hidden
                    />
                    <dt className="sr-only">{t('common.date')}</dt>
                    <dd>{formatDateRange(batch.startDate, batch.endDate)}</dd>
                </div>
                <div className="flex items-center gap-2">
                    <MapPin
                        className="size-3.5 shrink-0 text-kita-green-600"
                        aria-hidden
                    />
                    <dt className="sr-only">{t('common.location')}</dt>
                    <dd className="truncate">
                        {batch.locationName ?? t('common.online')} ·{' '}
                        {batch.deliveryMode}
                    </dd>
                </div>
            </dl>

            <div className="mt-auto flex items-end justify-between gap-3 pt-5">
                <p className="text-base font-extrabold text-kita-navy-900">
                    {formatRupiah(batch.price)}
                </p>

                <Link
                    href={show(batch.code)}
                    className="flex items-center gap-1.5 rounded-full bg-kita-green-500 px-4 py-2 text-xs font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                >
                    {batch.acceptsRegistration
                        ? t('common.register')
                        : t('common.detail')}
                    <ArrowRight className="size-3.5" aria-hidden />
                </Link>
            </div>
        </article>
    );
}
