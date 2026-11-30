import { Link, router, usePage } from '@inertiajs/react';
import { CalendarDays, MapPin, Users } from 'lucide-react';
import PublicLayout from '@/layouts/public-layout';
import {
    formatDate,
    formatDateRange,
    formatRupiah,
    seatLabel,
} from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { login } from '@/routes';
import { index as batchIndex, show as batchShow } from '@/routes/batches';
import { show as schemeShow } from '@/routes/schemes';
import { enroll } from '@/routes/batches';
import type { Auth } from '@/types/auth';

interface Session {
    title: string;
    date: string;
    startTime: string;
    endTime: string;
    type: string;
    mentorName: string | null;
}

interface Props {
    batch: {
        code: string;
        title: string | null;
        startDate: string;
        endDate: string;
        registrationClosesAt: string | null;
        locationName: string | null;
        address: string | null;
        mapsUrl: string | null;
        deliveryMode: string;
        price: string;
        basePrice: string;
        earlyBirdUntil: string | null;
        quota: number;
        seatsLeft: number;
        status: string;
        acceptsRegistration: boolean;
        scheme: {
            name: string;
            slug: string;
            summary: string | null;
            certificationBody: string | null;
            fieldName: string | null;
        };
        sessions: Session[];
        mentors: { name: string; jobTitle: string | null }[];
    };
}

export default function BatchShow({ batch }: Props) {
    const { t } = useTranslation();
    const hasDiscount = batch.price !== batch.basePrice;
    const { auth, errors } = usePage<{
        auth: Auth;
        errors: Record<string, string>;
    }>().props;
    const isParticipant = auth?.user?.role === 'participant';

    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <nav
                        aria-label={t('post.breadcrumb')}
                        className="text-xs text-kita-navy-300"
                    >
                        <Link
                            href={batchIndex()}
                            className="hover:text-kita-green-500"
                        >
                            {t('nav.batches')}
                        </Link>
                        <span className="mx-2">/</span>
                        <span>{batch.code}</span>
                    </nav>

                    <h1 className="mt-3 text-3xl font-bold text-white">
                        {batch.scheme.name}
                    </h1>
                    <p className="mt-2 text-sm text-kita-navy-300">
                        {[
                            batch.scheme.certificationBody,
                            batch.scheme.fieldName,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </p>

                    <span className="mt-4 inline-block rounded-full bg-white/10 px-3 py-1 text-xs text-white">
                        {batch.status}
                    </span>
                </div>
            </div>

            <div className="mx-auto grid max-w-6xl gap-10 px-4 py-12 lg:grid-cols-3">
                <div className="space-y-10 lg:col-span-2">
                    <section>
                        <h2 className="text-xl font-bold text-kita-navy-900">
                            {t('batch.info_title')}
                        </h2>
                        <dl className="mt-4 grid gap-5 sm:grid-cols-2">
                            <div className="flex gap-3">
                                <CalendarDays
                                    className="mt-0.5 size-5 shrink-0 text-kita-green-700"
                                    aria-hidden
                                />
                                <div>
                                    <dt className="text-xs text-kita-navy-500">
                                        {t('common.date')}
                                    </dt>
                                    <dd className="text-sm font-medium text-kita-navy-900">
                                        {formatDateRange(
                                            batch.startDate,
                                            batch.endDate,
                                        )}
                                    </dd>
                                </div>
                            </div>
                            <div className="flex gap-3">
                                <MapPin
                                    className="mt-0.5 size-5 shrink-0 text-kita-green-700"
                                    aria-hidden
                                />
                                <div>
                                    <dt className="text-xs text-kita-navy-500">
                                        {t('common.location')}
                                    </dt>
                                    <dd className="text-sm font-medium text-kita-navy-900">
                                        {batch.locationName ??
                                            t('common.online')}
                                    </dd>
                                    {batch.address && (
                                        <dd className="mt-0.5 text-xs text-kita-navy-500">
                                            {batch.address}
                                        </dd>
                                    )}
                                </div>
                            </div>
                            <div className="flex gap-3">
                                <Users
                                    className="mt-0.5 size-5 shrink-0 text-kita-green-700"
                                    aria-hidden
                                />
                                <div>
                                    <dt className="text-xs text-kita-navy-500">
                                        {t('batch.quota')}
                                    </dt>
                                    <dd className="text-sm font-medium text-kita-navy-900">
                                        {seatLabel(
                                            batch.seatsLeft,
                                            batch.quota,
                                        )}
                                    </dd>
                                </div>
                            </div>
                            {batch.registrationClosesAt && (
                                <div className="flex gap-3">
                                    <CalendarDays
                                        className="mt-0.5 size-5 shrink-0 text-kita-green-700"
                                        aria-hidden
                                    />
                                    <div>
                                        <dt className="text-xs text-kita-navy-500">
                                            {t('batch.registration_closes')}
                                        </dt>
                                        <dd className="text-sm font-medium text-kita-navy-900">
                                            {formatDate(
                                                batch.registrationClosesAt,
                                            )}
                                        </dd>
                                    </div>
                                </div>
                            )}
                        </dl>
                    </section>

                    {batch.sessions.length > 0 && (
                        <section>
                            <h2 className="text-xl font-bold text-kita-navy-900">
                                {t('batch.sessions_title')}
                            </h2>
                            <ol className="mt-4 divide-y divide-kita-navy-100 rounded-xl border border-kita-navy-100">
                                {batch.sessions.map((session, index) => (
                                    <li key={index} className="px-4 py-4">
                                        <div className="flex flex-wrap items-baseline justify-between gap-2">
                                            <p className="text-sm font-semibold text-kita-navy-900">
                                                {session.title}
                                            </p>
                                            <span className="rounded-full bg-kita-navy-50 px-2 py-0.5 text-xs text-kita-navy-500">
                                                {session.type}
                                            </span>
                                        </div>
                                        <p className="mt-1 text-xs text-kita-navy-500">
                                            {formatDate(session.date)} ·{' '}
                                            {session.startTime}–
                                            {session.endTime}
                                            {session.mentorName &&
                                                ` · ${session.mentorName}`}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        </section>
                    )}

                    {batch.mentors.length > 0 && (
                        <section>
                            <h2 className="text-xl font-bold text-kita-navy-900">
                                {t('batch.mentors_title')}
                            </h2>
                            <ul className="mt-4 grid gap-3 sm:grid-cols-2">
                                {batch.mentors.map((mentor) => (
                                    <li
                                        key={mentor.name}
                                        className="rounded-xl border border-kita-navy-100 px-4 py-3"
                                    >
                                        <p className="text-sm font-medium text-kita-navy-900">
                                            {mentor.name}
                                        </p>
                                        {mentor.jobTitle && (
                                            <p className="text-xs text-kita-navy-500">
                                                {mentor.jobTitle}
                                            </p>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </div>

                <aside>
                    <div className="sticky top-24 rounded-xl border border-kita-navy-100 bg-white p-6">
                        <p className="text-xs text-kita-navy-500">
                            {t('batch.price_label')}
                        </p>
                        <p className="mt-1 text-2xl font-bold text-kita-navy-900">
                            {formatRupiah(batch.price)}
                        </p>
                        {hasDiscount && (
                            <p className="mt-1 text-sm text-kita-navy-500 line-through">
                                {formatRupiah(batch.basePrice)}
                            </p>
                        )}
                        {hasDiscount && batch.earlyBirdUntil && (
                            <p className="mt-2 rounded-md bg-kita-green-100 px-3 py-2 text-xs text-kita-green-700">
                                {t('batch.early_bird', {
                                    date: formatDate(batch.earlyBirdUntil),
                                })}
                            </p>
                        )}

                        {errors.batch && (
                            <p className="mt-4 rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800">
                                {errors.batch}
                            </p>
                        )}

                        {batch.acceptsRegistration ? (
                            isParticipant ? (
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.post(enroll(batch.code).url)
                                    }
                                    className="mt-5 w-full rounded-full bg-kita-green-500 px-5 py-3 text-sm font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                                >
                                    {t('batch.enroll')}
                                </button>
                            ) : (
                                <Link
                                    href={
                                        login({
                                            query: {
                                                redirect: batchShow(batch.code)
                                                    .url,
                                            },
                                        }).url
                                    }
                                    className="mt-5 block w-full rounded-full bg-kita-green-500 px-5 py-3 text-center text-sm font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                                >
                                    {t('batch.login_to_enroll')}
                                </Link>
                            )
                        ) : (
                            <p className="mt-5 rounded-md bg-kita-navy-50 px-4 py-3 text-center text-sm text-kita-navy-500">
                                {batch.seatsLeft === 0
                                    ? t('batch.full')
                                    : t('batch.closed')}
                            </p>
                        )}

                        <Link
                            href={schemeShow(batch.scheme.slug)}
                            className="mt-3 block text-center text-sm text-kita-navy-700 hover:text-kita-green-700"
                        >
                            {t('batch.see_scheme')}
                        </Link>
                    </div>
                </aside>
            </div>
        </>
    );
}

BatchShow.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
