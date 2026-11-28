import { Deferred, Link, usePage } from '@inertiajs/react';
import {
    Award,
    BadgeCheck,
    CalendarDays,
    Check,
    Construction,
    GraduationCap,
    HardHat,
    Handshake,
    Layers,
    Play,
    ShieldCheck,
    Users,
    Zap,
} from 'lucide-react';
import { BatchCard } from '@/components/public/batch-card';
import {
    CategoryCard,
    type CategoryTint,
} from '@/components/public/category-card';
import { EmptyState } from '@/components/public/empty-state';
import { SchemeCard } from '@/components/public/scheme-card';
import { SectionHeading } from '@/components/public/section-heading';
import { Seo } from '@/components/public/seo';
import { SkeletonGrid } from '@/components/public/skeleton-grid';
import { HeroStat, StatCard } from '@/components/public/stat-card';
import PublicLayout from '@/layouts/public-layout';
import { formatDate } from '@/lib/format';
import { index as batchIndex } from '@/routes/batches';
import { index as blogIndex, show as blogShow } from '@/routes/blog';
import { index as corporateIndex } from '@/routes/corporate';
import { index as schemeIndex } from '@/routes/schemes';
import { register } from '@/routes';
import type {
    BatchCard as BatchCardData,
    CompanyInfo,
    PostCard,
    SchemeCard as SchemeCardData,
} from '@/types/public';

interface Field {
    name: string;
    slug: string;
    description: string | null;
    icon: string | null;
    schemesCount: number;
}

interface Testimonial {
    name: string;
    job_title: string | null;
    company_name: string | null;
    content: string;
    rating: number | null;
}

interface HomeProps {
    fields: Field[];
    featuredSchemes?: SchemeCardData[];
    upcomingBatches?: BatchCardData[];
    testimonials?: Testimonial[];
    latestPosts?: PostCard[];
    stats: { schemes: number; fields: number; openBatches: number };
}

/** Ikon dan tint kartu kategori, dipetakan dari slug bidang. */
const FIELD_STYLE: Record<
    string,
    { icon: typeof HardHat; tint: CategoryTint }
> = {
    'k3-umum-migas': { icon: HardHat, tint: 'mint' },
    'k3-kelistrikan-pertambangan': { icon: Zap, tint: 'lemon' },
    'alat-berat-lifting-scaffolding': { icon: Construction, tint: 'sky' },
};

const FALLBACK_TINTS: CategoryTint[] = [
    'mint',
    'lemon',
    'rose',
    'sky',
    'lilac',
    'sand',
];

const ADVANTAGES = [
    'Kurikulum 70% berbasis praktik lapangan nyata',
    'Diajar langsung oleh praktisi berpengalaman',
    'Sertifikasi resmi BNSP, Kemnaker, dan Migas',
    'Tempat Uji Kompetensi (TUK) dengan fasilitas lengkap',
    'Melayani perorangan maupun in-house perusahaan',
];

export default function Home({
    fields,
    featuredSchemes,
    upcomingBatches,
    testimonials,
    latestPosts,
    stats,
}: HomeProps) {
    const { company } = usePage<{ company: CompanyInfo }>().props;

    return (
        <>
            <Seo
                title={`${company.name} — Pelatihan & Uji Kompetensi K3 Bersertifikat`}
                description="Lembaga pelatihan dan Tempat Uji Kompetensi bidang K3. 17 skema sertifikasi, kurikulum 70% praktik, mentor praktisi berpengalaman."
                schema={{
                    '@context': 'https://schema.org',
                    '@type': 'EducationalOrganization',
                    name: company.legalName,
                    alternateName: company.shortName,
                    description: company.operationalStatus,
                    email: company.email,
                    address: {
                        '@type': 'PostalAddress',
                        streetAddress: company.address,
                        addressCountry: 'ID',
                    },
                    taxID: company.npwp,
                }}
            />

            {/* ---------------------------------------------------------- HERO */}
            <section className="relative overflow-hidden bg-kita-navy-900">
                <span
                    aria-hidden
                    className="absolute -top-24 -right-24 size-96 rounded-full bg-kita-green-500/15"
                />
                <span
                    aria-hidden
                    className="absolute -bottom-32 left-1/3 size-80 rounded-full bg-white/5"
                />

                <div className="relative mx-auto grid max-w-6xl gap-10 px-4 py-14 md:py-20 lg:grid-cols-2 lg:items-center">
                    <div>
                        <span className="inline-flex items-center gap-2 rounded-full bg-white/10 py-1.5 pr-4 pl-1.5 text-xs font-semibold text-white">
                            <span className="flex size-6 items-center justify-center rounded-full bg-kita-green-500">
                                <ShieldCheck
                                    className="size-3.5 text-white"
                                    aria-hidden
                                />
                            </span>
                            Tempat Uji Kompetensi & Lembaga Pelatihan
                        </span>

                        <h1 className="mt-5 text-3xl leading-[1.15] font-extrabold tracking-tight text-white md:text-5xl">
                            Tingkatkan Kompetensi K3 Anda bersama{' '}
                            <span className="text-kita-green-500">KITA</span>
                        </h1>

                        <p className="mt-5 max-w-xl text-sm leading-relaxed text-kita-navy-100 md:text-base">
                            Lembaga pelatihan profesional dan Tempat Uji
                            Kompetensi bidang K3. Kurikulum berbasis praktik,
                            diajar praktisi lapangan, diakhiri uji kompetensi
                            bersertifikat nasional.
                        </p>

                        <div className="mt-8 flex flex-wrap gap-3">
                            <Link
                                href={schemeIndex()}
                                className="rounded-full bg-kita-green-500 px-6 py-3 text-sm font-bold text-white transition-colors hover:bg-kita-green-600"
                            >
                                Jelajahi Program
                            </Link>
                            <Link
                                href={batchIndex()}
                                className="flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-bold text-kita-navy-900 transition-colors hover:bg-kita-navy-50"
                            >
                                <span className="flex size-6 items-center justify-center rounded-full bg-kita-green-500">
                                    <Play
                                        className="size-3 fill-white text-white"
                                        aria-hidden
                                    />
                                </span>
                                Lihat Jadwal
                            </Link>
                        </div>

                        <dl className="mt-10 flex flex-wrap gap-x-10 gap-y-5 border-t border-white/10 pt-7">
                            <HeroStat
                                icon={Layers}
                                value={`${stats.schemes}+`}
                                label="Skema sertifikasi"
                            />
                            <HeroStat
                                icon={GraduationCap}
                                value={`${stats.fields}`}
                                label="Bidang unggulan"
                            />
                            <HeroStat
                                icon={CalendarDays}
                                value={`${stats.openBatches}`}
                                label="Jadwal dibuka"
                            />
                        </dl>
                    </div>

                    {/* Area visual: lingkaran hijau + kartu statistik mengambang.
                        Pada rancangan aslinya lingkaran ini menjadi latar foto.
                        Selama foto fasilitas belum tersedia, ia dibuat sebagai
                        cincin agar terbaca sebagai hiasan, bukan blok kosong. */}
                    <div className="relative hidden min-h-[420px] lg:block">
                        <span
                            aria-hidden
                            className="absolute top-10 right-12 size-72 rounded-full border-[14px] border-kita-green-500/80"
                        />
                        <span
                            aria-hidden
                            className="absolute top-10 right-12 size-72 rounded-full bg-kita-green-500/10"
                        />
                        <span
                            aria-hidden
                            className="absolute top-24 right-26 size-44 rounded-full border-2 border-dashed border-white/20"
                        />
                        <img
                            src="/images/kita-check.png"
                            alt=""
                            aria-hidden
                            width={256}
                            height={256}
                            className="absolute top-[11.5rem] right-[11.5rem] size-20"
                        />

                        <StatCard
                            icon={Award}
                            value={`${stats.schemes} Skema`}
                            label="Sertifikasi kompetensi"
                            tint="green"
                            className="absolute top-4 right-0"
                        />
                        <StatCard
                            icon={Users}
                            value="Public & In-House"
                            label="Perorangan dan perusahaan"
                            tint="sky"
                            className="absolute top-1/2 left-0"
                        />
                        <StatCard
                            icon={BadgeCheck}
                            value="BNSP & Kemnaker"
                            label="Sertifikat diakui nasional"
                            tint="navy"
                            className="absolute right-8 bottom-6"
                        />
                    </div>
                </div>
            </section>

            {/* ---------------------------------------------------- KATEGORI */}
            <section className="bg-white py-16">
                <div className="mx-auto max-w-6xl px-4">
                    <SectionHeading
                        title="Jelajahi Bidang"
                        accent="Pelatihan Unggulan"
                        subtitle="Tiga bidang keahlian yang menjadi fokus KITA, masing-masing dengan skema sertifikasi yang diakui nasional."
                    />

                    <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {fields.map((field, index) => {
                            const style = FIELD_STYLE[field.slug];

                            return (
                                <CategoryCard
                                    key={field.slug}
                                    icon={style?.icon ?? HardHat}
                                    title={field.name}
                                    caption={`${field.schemesCount} skema pelatihan`}
                                    href={
                                        schemeIndex({
                                            query: { bidang: field.slug },
                                        }).url
                                    }
                                    tint={
                                        style?.tint ??
                                        FALLBACK_TINTS[
                                            index % FALLBACK_TINTS.length
                                        ]
                                    }
                                />
                            );
                        })}
                    </div>
                </div>
            </section>

            {/* ------------------------------------------------ MENGAPA KITA */}
            <section className="bg-kita-mist py-16">
                <div className="mx-auto grid max-w-6xl gap-10 px-4 lg:grid-cols-2 lg:items-center">
                    <div className="relative order-2 lg:order-1">
                        <span
                            aria-hidden
                            className="absolute -top-6 -left-6 size-40 rounded-full bg-kita-green-100"
                        />
                        <div className="relative grid gap-4 sm:grid-cols-2">
                            <StatCard
                                icon={HardHat}
                                value="70% Praktik"
                                label="Berbasis lapangan nyata"
                                tint="green"
                            />
                            <StatCard
                                icon={Users}
                                value="Praktisi"
                                label="Pengajar berpengalaman"
                                tint="sky"
                            />
                            <StatCard
                                icon={BadgeCheck}
                                value="TUK Resmi"
                                label="Tempat uji kompetensi"
                                tint="navy"
                            />
                            <StatCard
                                icon={Handshake}
                                value="Mitra LSP"
                                label="MoU lembaga sertifikasi"
                                tint="rose"
                            />
                        </div>
                    </div>

                    <div className="order-1 lg:order-2">
                        <SectionHeading
                            title="Mengapa Belajar bersama"
                            accent="KITA?"
                            align="left"
                        />

                        <ul className="mt-6 space-y-3.5">
                            {ADVANTAGES.map((item) => (
                                <li key={item} className="flex gap-3">
                                    <span className="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-kita-green-500">
                                        <Check
                                            className="size-3 text-white"
                                            aria-hidden
                                        />
                                    </span>
                                    <span className="text-sm text-kita-navy-700">
                                        {item}
                                    </span>
                                </li>
                            ))}
                        </ul>

                        <Link
                            href={corporateIndex()}
                            className="mt-7 inline-block rounded-full bg-kita-navy-900 px-6 py-3 text-sm font-bold text-white transition-colors hover:bg-kita-navy-800"
                        >
                            Pelatihan untuk Perusahaan
                        </Link>
                    </div>
                </div>
            </section>

            {/* ------------------------------------------------ PROGRAM UNGGULAN */}
            <section className="bg-white py-16">
                <div className="mx-auto max-w-6xl px-4">
                    <SectionHeading
                        title="Program"
                        accent="Unggulan"
                        subtitle="Skema pelatihan yang paling banyak diikuti peserta."
                        align="left"
                        action={
                            <Link
                                href={schemeIndex()}
                                className="rounded-full border border-kita-navy-200 px-5 py-2.5 text-sm font-semibold text-kita-navy-800 transition-colors hover:border-kita-green-500"
                            >
                                Lihat Semua Program →
                            </Link>
                        }
                    />

                    <div className="mt-8">
                        <Deferred
                            data="featuredSchemes"
                            fallback={<SkeletonGrid count={6} />}
                        >
                            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {(featuredSchemes ?? []).map((scheme) => (
                                    <SchemeCard
                                        key={scheme.code}
                                        scheme={scheme}
                                    />
                                ))}
                            </div>
                        </Deferred>
                    </div>
                </div>
            </section>

            {/* ------------------------------------------------------- JADWAL */}
            <section className="bg-kita-mist py-16">
                <div className="mx-auto max-w-6xl px-4">
                    <SectionHeading
                        title="Jadwal"
                        accent="Terdekat"
                        subtitle="Kuota terbatas. Pendaftaran ditutup beberapa hari sebelum pelaksanaan."
                        align="left"
                        action={
                            <Link
                                href={batchIndex()}
                                className="rounded-full border border-kita-navy-200 px-5 py-2.5 text-sm font-semibold text-kita-navy-800 transition-colors hover:border-kita-green-500"
                            >
                                Semua Jadwal →
                            </Link>
                        }
                    />

                    <div className="mt-8">
                        <Deferred
                            data="upcomingBatches"
                            fallback={<SkeletonGrid count={4} />}
                        >
                            {(upcomingBatches ?? []).length > 0 ? (
                                <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                                    {(upcomingBatches ?? []).map((batch) => (
                                        <BatchCard
                                            key={batch.code}
                                            batch={batch}
                                        />
                                    ))}
                                </div>
                            ) : (
                                <EmptyState
                                    title="Belum ada jadwal yang dibuka"
                                    description="Jadwal batch terdekat akan diumumkan di halaman ini."
                                />
                            )}
                        </Deferred>
                    </div>
                </div>
            </section>

            {/* --------------------------------------------------- TESTIMONI */}
            <Deferred data="testimonials" fallback={<></>}>
                {(testimonials ?? []).length > 0 ? (
                    <section className="bg-white py-16">
                        <div className="mx-auto max-w-6xl px-4">
                            <SectionHeading title="Kata" accent="Alumni" />

                            <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {(testimonials ?? []).map((item, index) => (
                                    <figure
                                        key={index}
                                        className="rounded-2xl border border-kita-navy-100 p-6"
                                    >
                                        <blockquote className="text-sm leading-relaxed text-kita-navy-700">
                                            “{item.content}”
                                        </blockquote>
                                        <figcaption className="mt-5 flex items-center gap-3 border-t border-kita-navy-100 pt-4">
                                            <span className="flex size-10 items-center justify-center rounded-full bg-kita-green-100 text-sm font-bold text-kita-green-700">
                                                {item.name.charAt(0)}
                                            </span>
                                            <span>
                                                <span className="block text-sm font-semibold text-kita-navy-900">
                                                    {item.name}
                                                </span>
                                                <span className="block text-xs text-kita-navy-500">
                                                    {[
                                                        item.job_title,
                                                        item.company_name,
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </span>
                                            </span>
                                        </figcaption>
                                    </figure>
                                ))}
                            </div>
                        </div>
                    </section>
                ) : null}
            </Deferred>

            {/* ----------------------------------------------------- ARTIKEL */}
            <Deferred data="latestPosts" fallback={<></>}>
                {(latestPosts ?? []).length > 0 ? (
                    <section className="bg-kita-mist py-16">
                        <div className="mx-auto max-w-6xl px-4">
                            <SectionHeading
                                title="Artikel"
                                accent="Terbaru"
                                align="left"
                                action={
                                    <Link
                                        href={blogIndex()}
                                        className="rounded-full border border-kita-navy-200 px-5 py-2.5 text-sm font-semibold text-kita-navy-800 transition-colors hover:border-kita-green-500"
                                    >
                                        Semua Artikel →
                                    </Link>
                                }
                            />

                            <div className="mt-8 grid gap-5 md:grid-cols-3">
                                {(latestPosts ?? []).map((post) => (
                                    <Link
                                        key={post.slug}
                                        href={blogShow(post.slug)}
                                        className="group rounded-2xl bg-white p-5 shadow-sm transition-shadow hover:shadow-lg"
                                    >
                                        {post.category && (
                                            <span className="inline-block rounded-full bg-kita-green-100 px-3 py-1 text-xs font-semibold text-kita-green-700">
                                                {post.category.name}
                                            </span>
                                        )}
                                        <h3 className="mt-3 line-clamp-2 text-base font-bold text-kita-navy-900 group-hover:text-kita-green-700">
                                            {post.title}
                                        </h3>
                                        {post.excerpt && (
                                            <p className="mt-2 line-clamp-2 text-sm text-kita-navy-500">
                                                {post.excerpt}
                                            </p>
                                        )}
                                        <p className="mt-4 text-xs text-kita-navy-400">
                                            {formatDate(post.publishedAt)}
                                            {post.readingMinutes &&
                                                ` · ${post.readingMinutes} menit baca`}
                                        </p>
                                    </Link>
                                ))}
                            </div>
                        </div>
                    </section>
                ) : null}
            </Deferred>

            {/* -------------------------------------------------------- AJAKAN */}
            <section className="bg-white pt-4 pb-16">
                <div className="mx-auto max-w-6xl px-4">
                    <div className="flex flex-wrap items-center gap-6 rounded-3xl bg-kita-navy-900 px-8 py-10">
                        <span className="flex size-16 shrink-0 items-center justify-center rounded-2xl bg-kita-green-500">
                            <GraduationCap
                                className="size-8 text-white"
                                aria-hidden
                            />
                        </span>

                        <div className="min-w-0 flex-1">
                            <h2 className="text-xl font-extrabold text-white md:text-2xl">
                                Mulai Tingkatkan Kompetensi Anda Hari Ini
                            </h2>
                            <p className="mt-1.5 text-sm text-kita-navy-100">
                                Buat akun gratis, pilih jadwal, dan lengkapi
                                berkas pendaftaran secara daring.
                            </p>
                        </div>

                        <Link
                            href={register()}
                            className="rounded-full bg-kita-green-500 px-7 py-3 text-sm font-bold text-white transition-colors hover:bg-kita-green-600"
                        >
                            Buat Akun Gratis →
                        </Link>
                    </div>
                </div>
            </section>
        </>
    );
}

Home.layout = (page: React.ReactNode) => <PublicLayout>{page}</PublicLayout>;
