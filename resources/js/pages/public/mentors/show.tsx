import { Deferred, Link } from '@inertiajs/react';
import { BadgeCheck, Linkedin } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import { Seo } from '@/components/public/seo';
import PublicLayout from '@/layouts/public-layout';
import { formatDateRange } from '@/lib/format';
import { index as mentorsIndex } from '@/routes/mentors';
import { show as batchShow } from '@/routes/batches';
import { show as schemeShow } from '@/routes/schemes';

interface Props {
    mentor: {
        id: number;
        name: string;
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
    const fullName = mentor.academicTitle
        ? `${mentor.name}, ${mentor.academicTitle}`
        : mentor.name;

    return (
        <>
            <Seo
                title={`${fullName} — Pengajar KITA`}
                description={
                    mentor.headline ?? `Profil pengajar ${mentor.name} di KITA.`
                }
                schema={{
                    '@context': 'https://schema.org',
                    '@type': 'Person',
                    name: fullName,
                    jobTitle: mentor.headline ?? 'Pengajar',
                    knowsAbout: mentor.expertise,
                }}
            />

            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-4xl px-4">
                    <nav
                        aria-label="Breadcrumb"
                        className="text-xs text-kita-navy-300"
                    >
                        <Link
                            href={mentorsIndex()}
                            className="hover:text-kita-green-500"
                        >
                            Pengajar
                        </Link>
                    </nav>

                    <div className="mt-3 flex flex-wrap items-start gap-4">
                        <h1 className="text-3xl font-bold text-white">
                            {fullName}
                        </h1>
                        {mentor.isAssessor && (
                            <span className="mt-2 flex items-center gap-1.5 rounded-full bg-kita-green-500 px-3 py-1 text-xs font-semibold text-kita-navy-950">
                                <BadgeCheck className="size-3.5" aria-hidden />
                                Asesor Kompetensi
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
                            Nomor lisensi asesor: {mentor.assessorLicenseNumber}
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

            <div className="mx-auto max-w-4xl space-y-10 px-4 py-12">
                {mentor.bio && (
                    <section>
                        <h2 className="text-xl font-bold text-kita-navy-900">
                            Profil
                        </h2>
                        <p className="mt-3 text-sm leading-relaxed text-kita-navy-700">
                            {mentor.bio}
                        </p>
                    </section>
                )}

                {mentor.expertise.length > 0 && (
                    <section>
                        <h2 className="text-xl font-bold text-kita-navy-900">
                            Bidang Keahlian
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
                            Sertifikasi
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
                        Program yang Diampu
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
                                    title="Belum ada penugasan tercatat"
                                    description="Program yang diampu pengajar ini akan muncul setelah ditugaskan ke batch."
                                />
                            </div>
                        )}
                    </Deferred>
                </section>

                <Deferred data="upcomingBatches" fallback={<></>}>
                    {(upcomingBatches ?? []).length > 0 ? (
                        <section>
                            <h2 className="text-xl font-bold text-kita-navy-900">
                                Jadwal Mendatang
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
