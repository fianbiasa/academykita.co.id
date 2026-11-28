import { Link, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    Check,
    Clock,
    Download,
    ShieldCheck,
} from 'lucide-react';
import { BatchCard } from '@/components/public/batch-card';
import { EmptyState } from '@/components/public/empty-state';
import { Seo } from '@/components/public/seo';
import PublicLayout from '@/layouts/public-layout';
import { formatRupiah } from '@/lib/format';
import { index as corporateIndex } from '@/routes/corporate';
import { index as schemeIndex, show as schemeShow } from '@/routes/schemes';
import type { BatchCard as BatchCardData, CompanyInfo } from '@/types/public';

interface Scheme {
    code: string;
    name: string;
    nameEn: string | null;
    slug: string;
    summary: string | null;
    description: string | null;
    targetAudience: string | null;
    requirements: string[];
    learningOutcomes: string[];
    facilities: string[];
    durationDays: number | null;
    durationHours: number | null;
    certificationBody: string;
    certificateValidityMonths: number | null;
    basePrice: string | null;
    brochurePath: string | null;
    metaTitle: string | null;
    metaDescription: string | null;
    field: { name: string; slug: string } | null;
    units: { code: string; title: string }[];
}

interface Props {
    scheme: Scheme;
    batches: BatchCardData[];
    relatedSchemes: { name: string; slug: string; summary: string | null }[];
    testimonials: {
        name: string;
        job_title: string | null;
        company_name: string | null;
        content: string;
    }[];
    faqs: { question: string; answer: string }[];
}

export default function SchemeShow({
    scheme,
    batches,
    relatedSchemes,
    testimonials,
    faqs,
}: Props) {
    const hasDetail =
        scheme.description ||
        scheme.requirements.length > 0 ||
        scheme.learningOutcomes.length > 0;

    const { company } = usePage<{ company: CompanyInfo }>().props;

    return (
        <>
            <Seo
                title={
                    scheme.metaTitle ?? `${scheme.name} — ${company.shortName}`
                }
                description={scheme.metaDescription ?? scheme.summary}
                schema={{
                    '@context': 'https://schema.org',
                    '@type': 'Course',
                    name: scheme.name,
                    description: scheme.summary ?? scheme.name,
                    provider: {
                        '@type': 'EducationalOrganization',
                        name: company.legalName,
                    },
                    educationalCredentialAwarded: scheme.certificationBody,
                    ...(scheme.basePrice
                        ? {
                              offers: {
                                  '@type': 'Offer',
                                  price: scheme.basePrice,
                                  priceCurrency: 'IDR',
                              },
                          }
                        : {}),
                }}
            />

            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <nav
                        aria-label="Breadcrumb"
                        className="text-xs text-kita-navy-300"
                    >
                        <Link
                            href={schemeIndex()}
                            className="hover:text-kita-green-500"
                        >
                            Pelatihan
                        </Link>
                        {scheme.field && (
                            <>
                                <span className="mx-2">/</span>
                                <Link
                                    href={schemeIndex({
                                        query: { bidang: scheme.field.slug },
                                    })}
                                    className="hover:text-kita-green-500"
                                >
                                    {scheme.field.name}
                                </Link>
                            </>
                        )}
                    </nav>

                    <h1 className="mt-3 text-3xl font-bold text-white">
                        {scheme.name}
                    </h1>
                    {scheme.nameEn && (
                        <p className="mt-1 text-sm text-kita-navy-300 italic">
                            {scheme.nameEn}
                        </p>
                    )}
                    {scheme.summary && (
                        <p className="mt-4 max-w-2xl text-sm text-kita-navy-100">
                            {scheme.summary}
                        </p>
                    )}

                    <dl className="mt-8 flex flex-wrap gap-x-10 gap-y-4 text-sm">
                        <div>
                            <dt className="text-xs text-kita-navy-300">
                                Lembaga sertifikasi
                            </dt>
                            <dd className="mt-1 flex items-center gap-1.5 font-medium text-white">
                                <ShieldCheck
                                    className="size-4 text-kita-green-500"
                                    aria-hidden
                                />
                                {scheme.certificationBody}
                            </dd>
                        </div>
                        {scheme.durationDays && (
                            <div>
                                <dt className="text-xs text-kita-navy-300">
                                    Durasi
                                </dt>
                                <dd className="mt-1 flex items-center gap-1.5 font-medium text-white">
                                    <Clock
                                        className="size-4 text-kita-green-500"
                                        aria-hidden
                                    />
                                    {scheme.durationDays} hari
                                    {scheme.durationHours &&
                                        ` · ${scheme.durationHours} JP`}
                                </dd>
                            </div>
                        )}
                        {scheme.certificateValidityMonths && (
                            <div>
                                <dt className="text-xs text-kita-navy-300">
                                    Masa berlaku
                                </dt>
                                <dd className="mt-1 font-medium text-white">
                                    {scheme.certificateValidityMonths / 12}{' '}
                                    tahun
                                </dd>
                            </div>
                        )}
                        <div>
                            <dt className="text-xs text-kita-navy-300">
                                Biaya
                            </dt>
                            <dd className="mt-1 font-medium text-kita-green-500">
                                {formatRupiah(scheme.basePrice)}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div className="mx-auto grid max-w-6xl gap-10 px-4 py-12 lg:grid-cols-3">
                <div className="space-y-10 lg:col-span-2">
                    {hasDetail ? (
                        <>
                            {scheme.description && (
                                <section>
                                    <h2 className="text-xl font-bold text-kita-navy-900">
                                        Tentang Program
                                    </h2>
                                    <div
                                        className="prose prose-sm mt-4 max-w-none text-kita-navy-700"
                                        dangerouslySetInnerHTML={{
                                            __html: scheme.description,
                                        }}
                                    />
                                </section>
                            )}

                            {scheme.targetAudience && (
                                <section>
                                    <h2 className="text-xl font-bold text-kita-navy-900">
                                        Sasaran Peserta
                                    </h2>
                                    <p className="mt-3 text-sm text-kita-navy-700">
                                        {scheme.targetAudience}
                                    </p>
                                </section>
                            )}

                            {scheme.requirements.length > 0 && (
                                <ListSection
                                    title="Persyaratan"
                                    items={scheme.requirements}
                                />
                            )}

                            {scheme.learningOutcomes.length > 0 && (
                                <ListSection
                                    title="Capaian Pembelajaran"
                                    items={scheme.learningOutcomes}
                                />
                            )}

                            {scheme.facilities.length > 0 && (
                                <ListSection
                                    title="Fasilitas"
                                    items={scheme.facilities}
                                />
                            )}
                        </>
                    ) : (
                        <EmptyState
                            title="Rincian program sedang disiapkan"
                            description="Deskripsi lengkap, persyaratan, dan silabus program ini akan segera tersedia. Hubungi tim KITA untuk informasi detail."
                        />
                    )}

                    {scheme.units.length > 0 && (
                        <section>
                            <h2 className="text-xl font-bold text-kita-navy-900">
                                Unit Kompetensi
                            </h2>
                            <ul className="mt-4 divide-y divide-kita-navy-100 rounded-xl border border-kita-navy-100">
                                {scheme.units.map((unit) => (
                                    <li key={unit.code} className="px-4 py-3">
                                        <p className="font-mono text-xs text-kita-navy-600">
                                            {unit.code}
                                        </p>
                                        <p className="mt-0.5 text-sm text-kita-navy-900">
                                            {unit.title}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}

                    <section id="jadwal">
                        <h2 className="text-xl font-bold text-kita-navy-900">
                            Jadwal Tersedia
                        </h2>
                        {batches.length > 0 ? (
                            <div className="mt-4 grid gap-4 sm:grid-cols-2">
                                {batches.map((batch) => (
                                    <BatchCard
                                        key={batch.code}
                                        batch={{
                                            ...batch,
                                            schemeName: scheme.name,
                                            schemeSlug: scheme.slug,
                                        }}
                                    />
                                ))}
                            </div>
                        ) : (
                            <div className="mt-4">
                                <EmptyState
                                    title="Belum ada jadwal yang dibuka"
                                    description="Jadwal batch berikutnya untuk program ini belum diumumkan. Ajukan permintaan jadwal khusus untuk tim perusahaan Anda."
                                    action={
                                        <Link
                                            href={corporateIndex()}
                                            className="inline-block rounded-md bg-kita-navy-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-kita-navy-800"
                                        >
                                            Ajukan Jadwal Khusus
                                        </Link>
                                    }
                                />
                            </div>
                        )}
                    </section>

                    {testimonials.length > 0 && (
                        <section>
                            <h2 className="text-xl font-bold text-kita-navy-900">
                                Kata Alumni
                            </h2>
                            <div className="mt-4 space-y-4">
                                {testimonials.map((item, index) => (
                                    <figure
                                        key={index}
                                        className="rounded-xl border border-kita-navy-100 p-5"
                                    >
                                        <blockquote className="text-sm text-kita-navy-700">
                                            “{item.content}”
                                        </blockquote>
                                        <figcaption className="mt-3 text-xs text-kita-navy-500">
                                            {item.name}
                                            {item.company_name &&
                                                ` · ${item.company_name}`}
                                        </figcaption>
                                    </figure>
                                ))}
                            </div>
                        </section>
                    )}

                    {faqs.length > 0 && (
                        <section>
                            <h2 className="text-xl font-bold text-kita-navy-900">
                                Pertanyaan Umum
                            </h2>
                            <dl className="mt-4 divide-y divide-kita-navy-100 rounded-xl border border-kita-navy-100">
                                {faqs.map((faq, index) => (
                                    <div key={index} className="px-4 py-4">
                                        <dt className="text-sm font-semibold text-kita-navy-900">
                                            {faq.question}
                                        </dt>
                                        <dd className="mt-1.5 text-sm text-kita-navy-500">
                                            {faq.answer}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        </section>
                    )}
                </div>

                <aside className="space-y-6">
                    <div className="sticky top-24 rounded-xl border border-kita-navy-100 bg-white p-6">
                        <p className="text-xs text-kita-navy-500">
                            Biaya mulai dari
                        </p>
                        <p className="mt-1 text-2xl font-bold text-kita-navy-900">
                            {formatRupiah(scheme.basePrice)}
                        </p>

                        <a
                            href="#jadwal"
                            className="mt-5 block rounded-md bg-kita-green-500 px-5 py-3 text-center text-sm font-semibold text-kita-navy-950 transition-colors hover:bg-kita-green-600"
                        >
                            {batches.length > 0
                                ? 'Lihat Jadwal & Daftar'
                                : 'Cek Ketersediaan'}
                        </a>

                        <Link
                            href={corporateIndex()}
                            className="mt-2 block rounded-md border border-kita-navy-100 px-5 py-3 text-center text-sm font-semibold text-kita-navy-900 hover:border-kita-navy-300"
                        >
                            Untuk Perusahaan
                        </Link>

                        {scheme.brochurePath && (
                            <a
                                href={`/storage/${scheme.brochurePath}`}
                                className="mt-4 flex items-center justify-center gap-2 text-sm text-kita-navy-700 hover:text-kita-green-700"
                            >
                                <Download className="size-4" aria-hidden />
                                Unduh brosur
                            </a>
                        )}

                        {batches.length > 0 && (
                            <p className="mt-4 flex items-center justify-center gap-1.5 text-xs text-kita-navy-500">
                                <CalendarDays
                                    className="size-3.5"
                                    aria-hidden
                                />
                                {batches.length} jadwal tersedia
                            </p>
                        )}
                    </div>

                    {relatedSchemes.length > 0 && (
                        <div className="rounded-xl border border-kita-navy-100 p-6">
                            <h2 className="text-sm font-semibold text-kita-navy-900">
                                Program Terkait
                            </h2>
                            <ul className="mt-3 space-y-3">
                                {relatedSchemes.map((item) => (
                                    <li key={item.slug}>
                                        <Link
                                            href={schemeShow(item.slug)}
                                            className="text-sm text-kita-navy-700 hover:text-kita-green-700"
                                        >
                                            {item.name}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </aside>
            </div>
        </>
    );
}

function ListSection({ title, items }: { title: string; items: string[] }) {
    return (
        <section>
            <h2 className="text-xl font-bold text-kita-navy-900">{title}</h2>
            <ul className="mt-4 space-y-2.5">
                {items.map((item, index) => (
                    <li
                        key={index}
                        className="flex gap-3 text-sm text-kita-navy-700"
                    >
                        <Check
                            className="mt-0.5 size-4 shrink-0 text-kita-green-700"
                            aria-hidden
                        />
                        <span>{item}</span>
                    </li>
                ))}
            </ul>
        </section>
    );
}

SchemeShow.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
