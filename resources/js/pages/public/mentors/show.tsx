import { Deferred, Link } from '@inertiajs/react';
import { BadgeCheck, Linkedin } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import PublicLayout from '@/layouts/public-layout';
import { formatDateRange } from '@/lib/format';
import { mediaUrl } from '@/lib/media';
import { useTranslation } from '@/lib/i18n';
import { index as mentorsIndex } from '@/routes/mentors';
import { show as batchShow } from '@/routes/batches';
import { show as schemeShow } from '@/routes/schemes';

interface Props {
    mentor: {
        id: number;
        name: string;
        avatarPath: string | null;
        academicTitle: string | null;
        headline: string | null;
        bio: string | null;
        expertise: string[];
        certifications: {
            name?: string;
            issuer?: string;
            number?: string;
            year?: string;
        }[];
        isAssessor: boolean;
        assessorLicenseNumber: string | null;
        linkedinUrl: string | null;
    };
    schemes?: { name: string; slug: string; summary: string | null }[];
    upcomingBatches?: {
        code: string;
        schemeName: string;
        startDate: string;
        endDate: string;
    }[];
}

export default function MentorShow({
    mentor,
    schemes,
    upcomingBatches,
}: Props) {
    const { t } = useTranslation();
    const fullName = mentor.academicTitle
        ? `${mentor.name}, ${mentor.academicTitle}`
        : mentor.name;

    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-4xl px-4">
                    <nav
                        aria-label={t('post.breadcrumb')}
                        className="text-xs text-kita-navy-300"
                    >
                        <Link
                            href={mentorsIndex()}
                            className="hover:text-kita-green-500"
                        >
                            {t('nav.mentors')}
                        </Link>
                    </nav>

                    <div className="mt-4 flex flex-col gap-6 sm:flex-row sm:items-start">
                        {/*
                            Foto di samping nama, bukan di atasnya:
                            kepala halaman ini berlatar navy dan yang
                            dicari pengunjung lebih dulu adalah namanya.
                        */}
                        {mentor.avatarPath !== null && (
                            <img
                                src={mediaUrl(mentor.avatarPath) ?? ''}
                                alt={fullName}
                                width={128}
                                height={128}
                                className="size-32 shrink-0 rounded-full object-cover ring-2 ring-kita-navy-800"
                            />
                        )}

                        <div className="min-w-0">
                            <div className="flex flex-wrap items-start gap-4">
                                <h1 className="text-3xl font-bold text-white">
                                    {fullName}
                                </h1>
                                {mentor.isAssessor && (
                                    <span className="mt-2 flex items-center gap-1.5 rounded-full bg-kita-green-500 px-3 py-1 text-xs font-semibold text-kita-navy-950">
                                        <BadgeCheck
                                            className="size-3.5"
                                            aria-hidden
                                        />
                                        {t('mentor.assessor_badge')}
                                    </span>
                                )}
                            </div>

                            {mentor.headline && (
                                <p className="mt-2 text-sm text-kita-navy-300">
                                    {mentor.headline}
                                </p>
                            )}

                            {mentor.assessorLicenseNumber && (
                                <p className="mt-3 font-mono text-xs text-kita-navy-100">
                                    {t('mentor.license_number', {
                                        number: mentor.assessorLicenseNumber,
                                    })}
                                </p>
                            )}

                            {mentor.linkedinUrl && (
                                <a
                                    href={mentor.linkedinUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="mt-4 inline-flex items-center gap-1.5 text-sm text-kita-navy-300 hover:text-kita-green-500"
                                >
                                    <Linkedin className="size-4" aria-hidden />
                                    LinkedIn
                                </a>
                            )}
                        </div>
                    </div>
                </div>
            </div>

            <div className="mx-auto max-w-4xl space-y-10 px-4 py-12">
                {mentor.bio && (
                    <section>
                        <h2 className="text-xl font-bold text-kita-navy-900">
                            {t('mentor.profile')}
                        </h2>
                        <p className="mt-3 text-sm leading-relaxed text-kita-navy-700">
                            {mentor.bio}
                        </p>
                    </section>
                )}

                {mentor.expertise.length > 0 && (
                    <section>
                        <h2 className="text-xl font-bold text-kita-navy-900">
                            {t('mentor.expertise')}
                        </h2>
                        <ul className="mt-4 flex flex-wrap gap-2">
                            {mentor.expertise.map((item) => (
                                <li
                                    key={item}
                                    className="rounded-full bg-kita-navy-50 px-3 py-1.5 text-sm text-kita-navy-700"
                                >
                                    {item}
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                {mentor.certifications.length > 0 && (
                    <section>
                        <h2 className="text-xl font-bold text-kita-navy-900">
                            {t('mentor.certifications')}
                        </h2>
                        <ul className="mt-4 divide-y divide-kita-navy-100 rounded-xl border border-kita-navy-100">
                            {mentor.certifications.map((cert, index) => (
                                <li key={index} className="px-4 py-3">
                                    <p className="text-sm font-medium text-kita-navy-900">
                                        {cert.name ?? '-'}
                                    </p>
                                    <p className="text-xs text-kita-navy-500">
                                        {[cert.issuer, cert.number, cert.year]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <section>
                    <h2 className="text-xl font-bold text-kita-navy-900">
                        {t('mentor.schemes')}
                    </h2>
                    <Deferred
                        data="schemes"
                        fallback={
                            <div className="mt-4 h-24 animate-pulse rounded-xl border border-kita-navy-100 bg-kita-navy-50" />
                        }
                    >
                        {(schemes ?? []).length > 0 ? (
                            <ul className="mt-4 grid gap-3 sm:grid-cols-2">
                                {(schemes ?? []).map((scheme) => (
                                    <li
                                        key={scheme.slug}
                                        className="rounded-xl border border-kita-navy-100 p-4"
                                    >
                                        <Link
                                            href={schemeShow(scheme.slug)}
                                            className="text-sm font-medium text-kita-navy-900 hover:text-kita-navy-700"
                                        >
                                            {scheme.name}
                                        </Link>
                                        {scheme.summary && (
                                            <p className="mt-1 line-clamp-2 text-xs text-kita-navy-500">
                                                {scheme.summary}
                                            </p>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <div className="mt-4">
                                <EmptyState
                                    title={t('mentor.schemes_empty_title')}
                                    description={t(
                                        'mentor.schemes_empty_description',
                                    )}
                                />
                            </div>
                        )}
                    </Deferred>
                </section>

                <Deferred data="upcomingBatches" fallback={<></>}>
                    {(upcomingBatches ?? []).length > 0 ? (
                        <section>
                            <h2 className="text-xl font-bold text-kita-navy-900">
                                {t('mentor.upcoming')}
                            </h2>
                            <ul className="mt-4 divide-y divide-kita-navy-100 rounded-xl border border-kita-navy-100">
                                {(upcomingBatches ?? []).map((batch) => (
                                    <li key={batch.code} className="px-4 py-3">
                                        <Link
                                            href={batchShow(batch.code)}
                                            className="text-sm font-medium text-kita-navy-900 hover:text-kita-navy-700"
                                        >
                                            {batch.schemeName}
                                        </Link>
                                        <p className="text-xs text-kita-navy-500">
                                            {formatDateRange(
                                                batch.startDate,
                                                batch.endDate,
                                            )}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    ) : null}
                </Deferred>
            </div>
        </>
    );
}

MentorShow.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
