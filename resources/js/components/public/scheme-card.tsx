import { Link } from '@inertiajs/react';
import { ArrowRight, Clock, HardHat, ShieldCheck } from 'lucide-react';
import { MediaImage } from '@/components/public/media-image';
import { formatRupiah } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { show } from '@/routes/schemes';
import type { SchemeCard as SchemeCardData } from '@/types/public';

export function SchemeCard({ scheme }: { scheme: SchemeCardData }) {
    const { t } = useTranslation();

    return (
        <article className="group flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-kita-navy-100 transition-shadow hover:shadow-xl">
            <div className="relative">
                {scheme.thumbnailPath ? (
                    <MediaImage
                        path={scheme.thumbnailPath}
                        alt={t('common.scheme_illustration', {
                            name: scheme.name,
                        })}
                        width={640}
                        height={360}
                        className="aspect-video w-full object-cover"
                    />
                ) : (
                    /* Gambar program belum tersedia. Blok bermerek ini menjaga
                       kartu tetap utuh, alih-alih menyisakan ruang kosong. */
                    <div
                        aria-hidden
                        className="relative flex aspect-video w-full items-center justify-center overflow-hidden bg-kita-navy-800"
                    >
                        <span className="absolute -top-8 -right-6 size-28 rounded-full bg-kita-green-500/25" />
                        <span className="absolute -bottom-10 -left-4 size-24 rounded-full bg-white/5" />
                        <HardHat className="relative size-10 text-kita-green-500" />
                    </div>
                )}

                {scheme.field && (
                    <span className="absolute top-3 left-3 rounded-full bg-white/95 px-3 py-1 text-[11px] font-bold text-kita-navy-800 shadow-sm">
                        {scheme.field.name}
                    </span>
                )}
            </div>

            <div className="flex flex-1 flex-col p-5">
                <h3 className="text-base leading-snug font-bold text-kita-navy-900 group-hover:text-kita-green-700">
                    <Link href={show(scheme.slug)}>{scheme.name}</Link>
                </h3>

                {scheme.nameEn && (
                    <p className="mt-0.5 text-xs text-kita-navy-400 italic">
                        {scheme.nameEn}
                    </p>
                )}

                <dl className="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-kita-navy-500">
                    {scheme.certificationBody && (
                        <div className="flex items-center gap-1.5">
                            <ShieldCheck
                                className="size-3.5 text-kita-green-600"
                                aria-hidden
                            />
                            <dt className="sr-only">
                                {t('common.certification_body')}
                            </dt>
                            <dd>{scheme.certificationBody}</dd>
                        </div>
                    )}
                    {scheme.durationDays && (
                        <div className="flex items-center gap-1.5">
                            <Clock
                                className="size-3.5 text-kita-green-600"
                                aria-hidden
                            />
                            <dt className="sr-only">{t('common.duration')}</dt>
                            <dd>
                                {t('common.days', {
                                    count: scheme.durationDays,
                                })}
                            </dd>
                        </div>
                    )}
                </dl>

                <div className="mt-auto flex items-end justify-between gap-3 pt-5">
                    {/*
                        Label "Mulai dari" hanya dipasang ketika ada
                        angkanya. Tanpa batch terjadwal yang tercetak
                        adalah "Mulai dari / Hubungi kami" — dua baris
                        yang saling bertentangan.
                    */}
                    <div>
                        {scheme.startingPrice !== null && (
                            <p className="text-[11px] text-kita-navy-400">
                                {t('common.from_price')}
                            </p>
                        )}
                        <p className="text-lg font-extrabold text-kita-navy-900">
                            {formatRupiah(scheme.startingPrice)}
                        </p>
                    </div>

                    <Link
                        href={show(scheme.slug)}
                        className="flex items-center gap-1.5 rounded-full bg-kita-green-500 px-4 py-2 text-xs font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                    >
                        {t('common.detail')}
                        <ArrowRight className="size-3.5" aria-hidden />
                    </Link>
                </div>

                {scheme.openBatchesCount !== undefined &&
                    scheme.openBatchesCount > 0 && (
                        <p className="mt-3 border-t border-kita-navy-100 pt-3 text-xs font-medium text-kita-green-700">
                            {t('common.open_batches', {
                                count: scheme.openBatchesCount,
                            })}
                        </p>
                    )}
            </div>
        </article>
    );
}
