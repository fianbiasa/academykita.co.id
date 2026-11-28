import { Link } from '@inertiajs/react';
import { CalendarDays, MapPin } from 'lucide-react';
import { formatDateRange, formatRupiah, seatLabel } from '@/lib/format';
import { show } from '@/routes/batches';
import type { BatchCard as BatchCardData } from '@/types/public';

export function BatchCard({ batch }: { batch: BatchCardData }) {
    const urgent = batch.seatsLeft > 0 && batch.seatsLeft <= 3;

    return (
        <Link
            href={show(batch.code)}
            className="group flex flex-col rounded-xl border border-kita-navy-100 bg-white p-5 transition-shadow hover:shadow-lg"
        >
            <h3 className="text-base font-semibold text-kita-navy-900 group-hover:text-kita-sky-700">
                {batch.schemeName}
            </h3>

            <dl className="mt-3 space-y-2 text-sm text-kita-navy-500">
                <div className="flex items-center gap-2">
                    <CalendarDays className="size-4 shrink-0 text-kita-gold-700" aria-hidden />
                    <dt className="sr-only">Tanggal</dt>
                    <dd>{formatDateRange(batch.startDate, batch.endDate)}</dd>
                </div>
                <div className="flex items-center gap-2">
                    <MapPin className="size-4 shrink-0 text-kita-gold-700" aria-hidden />
                    <dt className="sr-only">Lokasi</dt>
                    <dd>
                        {batch.locationName ?? 'Daring'} · {batch.deliveryMode}
                    </dd>
                </div>
            </dl>

            <div className="mt-4 flex items-end justify-between border-t border-kita-navy-100 pt-4">
                <p className="text-sm font-semibold text-kita-navy-900">
                    {formatRupiah(batch.price)}
                </p>

                <span
                    className={
                        batch.seatsLeft === 0
                            ? 'rounded-full bg-kita-navy-100 px-2.5 py-1 text-xs font-medium text-kita-navy-500'
                            : urgent
                              ? 'rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-800'
                              : 'rounded-full bg-kita-gold-100 px-2.5 py-1 text-xs font-medium text-kita-gold-700'
                    }
                >
                    {seatLabel(batch.seatsLeft, batch.quota)}
                </span>
            </div>
        </Link>
    );
}
