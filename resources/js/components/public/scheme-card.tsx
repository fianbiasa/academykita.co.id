import { Link } from '@inertiajs/react';
import { Clock, ShieldCheck } from 'lucide-react';
import { MediaImage } from '@/components/public/media-image';
import { formatRupiah } from '@/lib/format';
import { show } from '@/routes/schemes';
import type { SchemeCard as SchemeCardData } from '@/types/public';

export function SchemeCard({ scheme }: { scheme: SchemeCardData }) {
    return (
        <Link
            href={show(scheme.slug)}
            className="group flex flex-col rounded-xl border border-kita-navy-100 bg-white p-5 transition-shadow hover:shadow-lg"
        >
            {scheme.thumbnailPath && (
                <MediaImage
                    path={scheme.thumbnailPath}
                    alt={`Ilustrasi program ${scheme.name}`}
                    width={640}
                    height={360}
                    className="mb-4 aspect-video w-full rounded-lg object-cover"
                />
            )}

            {scheme.field && (
                <span className="text-xs font-medium text-kita-sky-600">
                    {scheme.field.name}
                </span>
            )}

            <h3 className="mt-2 text-base font-semibold text-kita-navy-900 group-hover:text-kita-sky-700">
                {scheme.name}
            </h3>

            {scheme.nameEn && (
                <p className="text-xs text-kita-navy-500 italic">{scheme.nameEn}</p>
            )}

            {scheme.summary && (
                <p className="mt-3 line-clamp-2 text-sm text-kita-navy-500">{scheme.summary}</p>
            )}

            <dl className="mt-4 flex flex-wrap gap-x-4 gap-y-2 text-xs text-kita-navy-500">
                <div className="flex items-center gap-1.5">
                    <ShieldCheck className="size-3.5 text-kita-lime-700" aria-hidden />
                    <dt className="sr-only">Lembaga sertifikasi</dt>
                    <dd>{scheme.certificationBody}</dd>
                </div>
                {scheme.durationDays && (
                    <div className="flex items-center gap-1.5">
                        <Clock className="size-3.5 text-kita-lime-700" aria-hidden />
                        <dt className="sr-only">Durasi</dt>
                        <dd>{scheme.durationDays} hari</dd>
                    </div>
                )}
            </dl>

            <div className="mt-4 flex items-end justify-between border-t border-kita-navy-100 pt-4">
                <div>
                    <p className="text-xs text-kita-navy-500">Mulai dari</p>
                    <p className="text-sm font-semibold text-kita-navy-900">
                        {formatRupiah(scheme.basePrice)}
                    </p>
                </div>

                {scheme.openBatchesCount !== undefined && scheme.openBatchesCount > 0 && (
                    <span className="rounded-full bg-kita-lime-100 px-2.5 py-1 text-xs font-medium text-kita-lime-700">
                        {scheme.openBatchesCount} jadwal dibuka
                    </span>
                )}
            </div>
        </Link>
    );
}
