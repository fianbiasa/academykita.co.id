import { Deferred, Link } from '@inertiajs/react';
import { mediaUrl } from '@/lib/media';
import {
    PlayCircle,
    Award,
    BadgeCheck,
    CalendarDays,
    Check,
    GraduationCap,
    HardHat,
    Handshake,
    Layers,
    Play,
    ShieldCheck,
    Users,
} from 'lucide-react';
import { BatchCard } from '@/components/public/batch-card';
import {
    CategoryCard,
    type CategoryTint,
} from '@/components/public/category-card';
import { EmptyState } from '@/components/public/empty-state';
import { SchemeCard } from '@/components/public/scheme-card';
import { SectionHeading } from '@/components/public/section-heading';
import { SkeletonGrid } from '@/components/public/skeleton-grid';
import { HeroStat, StatCard } from '@/components/public/stat-card';
import { VideoBadge } from '@/components/public/video-badge';
import PublicLayout from '@/layouts/public-layout';
import { formatDate } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index as batchIndex } from '@/routes/batches';
import { index as blogIndex, show as blogShow } from '@/routes/blog';
import { index as corporateIndex } from '@/routes/corporate';
import { index as schemeIndex } from '@/routes/schemes';
import { register } from '@/routes';
import { show as testimonialShow } from '@/routes/testimonials';
import type {
    BatchCard as BatchCardData,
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
    slug: string;
    name: string;
    job_title: string | null;
    company_name: string | null;
    content: string;
    rating: number | null;
    has_video: boolean;
}

/**
 * Teks beranda yang dapat diubah dari Pengaturan → Konten Halaman.
 *
 * Tidak ada yang boleh null kecuali fotonya: kolom yang belum diisi
 * sudah jatuh kembali ke kamus di sisi server, sehingga komponen ini
 * tidak perlu menyediakan cadangan apa pun lagi.
 */
interface KontenBeranda {
    hero_badge: string;
    hero_headline: string;
    hero_headline_accent: string;
    hero_lead: string;
    hero_cta_programs: string;
    hero_cta_schedule: string;
    hero_photo: string | null;
    card_schemes_value: string;
    card_schemes_label: string;
    card_audience_value: string;
    card_audience_label: string;
    card_recognised_value: string;
    card_recognised_label: string;
    fields_title: string;
    fields_accent: string;
    fields_subtitle: string;
    why_title: string;
    why_accent: string;
    why_cards: { nilai: string; label: string }[];
    advantages: string[];
    cta_corporate: string;
}

interface HomeProps {
    konten: KontenBeranda;
    fields: Field[];
    featuredSchemes?: SchemeCardData[];
    upcomingBatches?: BatchCardData[];
    testimonials?: Testimonial[];
    latestPosts?: PostCard[];
    stats: { schemes: number; fields: number; openBatches: number };
}

/*
 * Tint kartu kategori, dipetakan dari slug bidang.
 *
 * IKONNYA TIDAK LAGI DI SINI. Dulu tabel ini menentukan keduanya, dan
 * akibatnya kolom `icon` yang diisi staf di halaman admin tidak pernah
 * terbaca: bidang yang slug-nya tidak tercantum selalu mendapat
 * HardHat, berapa kali pun ikonnya diganti. Sekarang ikon datang dari
 * basis data, dan yang tersisa di sini hanya warnanya.
 */
const FIELD_TINT: Record<string, CategoryTint> = {
    'k3-umum-migas': 'mint',
    'k3-kelistrikan-pertambangan': 'lemon',
    'alat-berat-lifting-scaffolding': 'sky',
};

const FALLBACK_TINTS: CategoryTint[] = [
    'mint',
    'lemon',
    'rose',
    'sky',
    'lilac',
    'sand',
];

/*
 * Keunggulan disimpan sebagai daftar kunci, bukan sebagai daftar kalimat.
 * Nomornya ikut menjadi `key` React, sehingga urutannya tidak bergantung
 * pada isi teks yang berganti saat bahasanya berganti.
 */
/*
 * Ikon dan warna kartu nilai diputar berurutan.
 *
 * Jumlah kartunya kini ditentukan admin, jadi ikonnya tidak dapat
 * dipasangkan satu-satu lagi. Diputar dengan modulo: empat kartu
 * mendapat empat rupa berbeda, dan kartu kelima mengulang dari awal
 * alih-alih tampil tanpa ikon.
 */
const RUPA_KARTU = [
    { icon: HardHat, tint: 'green' as const },
    { icon: Users, tint: 'sky' as const },
    { icon: BadgeCheck, tint: 'navy' as const },
    { icon: Handshake, tint: 'rose' as const },
];

export default function Home({
    konten,
    fields,
    featuredSchemes,
    upcomingBatches,
    testimonials,
    latestPosts,
    stats,
}: HomeProps) {
    const { t } = useTranslation();

    return (
        <>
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
                            {konten.hero_badge}
                        </span>

                        <h1 className="mt-5 text-3xl leading-[1.15] font-extrabold tracking-tight text-white md:text-5xl">
                            {konten.hero_headline}{' '}
                            <span className="text-kita-green-500">
                                {konten.hero_headline_accent}
                            </span>
                        </h1>

                        <p className="mt-5 max-w-xl text-sm leading-relaxed text-kita-navy-100 md:text-base">
                            {konten.hero_lead}
                        </p>

                        <div className="mt-8 flex flex-wrap gap-3">
                            <Link
                                href={schemeIndex()}
                                className="rounded-full bg-kita-green-500 px-6 py-3 text-sm font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                            >
                                {konten.hero_cta_programs}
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
                                {konten.hero_cta_schedule}
                            </Link>
                        </div>

                        <dl className="mt-10 flex flex-wrap gap-x-10 gap-y-5 border-t border-white/10 pt-7">
                            <HeroStat
                                icon={Layers}
                                value={`${stats.schemes}+`}
                                label={t('home.stat_schemes')}
                            />
                            <HeroStat
                                icon={GraduationCap}
                                value={`${stats.fields}`}
                                label={t('home.stat_fields')}
                            />
                            <HeroStat
                                icon={CalendarDays}
                                value={`${stats.openBatches}`}
                                label={t('home.stat_open_batches')}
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
                        {konten.hero_photo === null ? (
                            <>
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
                            </>
                        ) : (
                            /*
                                Foto mengisi lingkarannya, bukan menimpanya:
                                cincin hijau tetap menjadi bingkai, dan tiga
                                kartu mengambang tetap di tempatnya. Inilah
                                rancangan aslinya — cincin kosong selama ini
                                hanyalah penahan sampai fotonya ada.
                            */
                            <img
                                src={mediaUrl(konten.hero_photo) ?? ''}
                                alt=""
                                aria-hidden
                                width={288}
                                height={288}
                                className="absolute top-10 right-12 size-72 rounded-full object-cover"
                            />
                        )}

                        <StatCard
                            icon={Award}
                            value={konten.card_schemes_value.replace(
                                ':count',
                                String(stats.schemes),
                            )}
                            label={konten.card_schemes_label}
                            tint="green"
                            className="absolute top-4 right-0"
                        />
                        <StatCard
                            icon={Users}
                            value={konten.card_audience_value}
                            label={konten.card_audience_label}
                            tint="sky"
                            className="absolute top-1/2 left-0"
                        />
                        <StatCard
                            icon={BadgeCheck}
                            value={konten.card_recognised_value}
                            label={konten.card_recognised_label}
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
                        title={konten.fields_title}
                        accent={konten.fields_accent}
                        subtitle={konten.fields_subtitle}
                    />

                    <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {fields.map((field, index) => {
                            const tint =
                                FIELD_TINT[field.slug] ??
                                FALLBACK_TINTS[index % FALLBACK_TINTS.length];

                            return (
                                <CategoryCard
                                    key={field.slug}
                                    iconName={field.icon}
                                    title={field.name}
                                    caption={t('home.field_caption', {
                                        count: field.schemesCount,
                                    })}
                                    href={
                                        schemeIndex({
                                            query: { bidang: field.slug },
                                        }).url
                                    }
                                    tint={tint}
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
                            {konten.why_cards.map((kartu, i) => {
                                const rupa = RUPA_KARTU[i % RUPA_KARTU.length];

                                return (
                                    <StatCard
                                        key={`${kartu.nilai}-${i}`}
                                        icon={rupa.icon}
                                        value={kartu.nilai}
                                        label={kartu.label}
                                        tint={rupa.tint}
                                    />
                                );
                            })}
                        </div>
                    </div>

                    <div className="order-1 lg:order-2">
                        <SectionHeading
                            title={konten.why_title}
                            accent={konten.why_accent}
                            align="left"
                        />

                        <ul className="mt-6 space-y-3.5">
                            {konten.advantages.map((poin, i) => (
                                <li key={`${poin}-${i}`} className="flex gap-3">
                                    <span className="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-kita-green-500">
                                        <Check
                                            className="size-3 text-white"
                                            aria-hidden
                                        />
                                    </span>
                                    <span className="text-sm text-kita-navy-700">
                                        {poin}
                                    </span>
                                </li>
                            ))}
                        </ul>

                        <Link
                            href={corporateIndex()}
                            className="mt-7 inline-block rounded-full bg-kita-navy-900 px-6 py-3 text-sm font-bold text-white transition-colors hover:bg-kita-navy-800"
                        >
                            {konten.cta_corporate}
                        </Link>
                    </div>
                </div>
            </section>

            {/* ------------------------------------------------ PROGRAM UNGGULAN */}
            <section className="bg-white py-16">
                <div className="mx-auto max-w-6xl px-4">
                    <SectionHeading
                        title={t('home.featured_title')}
                        accent={t('home.featured_accent')}
                        subtitle={t('home.featured_subtitle')}
                        align="left"
                        action={
                            <Link
                                href={schemeIndex()}
                                className="rounded-full border border-kita-navy-200 px-5 py-2.5 text-sm font-semibold text-kita-navy-800 transition-colors hover:border-kita-green-500"
                            >
                                {t('home.featured_all')}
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
                        title={t('home.batches_title')}
                        accent={t('home.batches_accent')}
                        subtitle={t('home.batches_subtitle')}
                        align="left"
                        action={
                            <Link
                                href={batchIndex()}
                                className="rounded-full border border-kita-navy-200 px-5 py-2.5 text-sm font-semibold text-kita-navy-800 transition-colors hover:border-kita-green-500"
                            >
                                {t('home.batches_all')}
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
                                    title={t('home.batches_empty_title')}
                                    description={t(
                                        'home.batches_empty_description',
                                    )}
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
                            <SectionHeading
                                title={t('home.testimonials_title')}
                                accent={t('home.testimonials_accent')}
                            />

                            <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {(testimonials ?? []).map((item) => (
                                    <Link
                                        key={item.slug}
                                        href={testimonialShow(item.slug)}
                                        className="group flex flex-col rounded-2xl border border-kita-navy-100 p-6 transition-colors hover:border-kita-green-500"
                                    >
                                        {item.has_video && (
                                            <span className="mb-3 inline-flex w-fit items-center gap-1.5 rounded-full bg-kita-green-100 px-2.5 py-1 text-xs font-semibold text-kita-green-700">
                                                <PlayCircle
                                                    className="size-3.5"
                                                    aria-hidden
                                                />
                                                Ada video
                                            </span>
                                        )}
                                        <blockquote className="line-clamp-5 flex-1 text-sm leading-relaxed text-kita-navy-700">
                                            “{item.content}”
                                        </blockquote>
                                        <span className="mt-5 flex items-center gap-3 border-t border-kita-navy-100 pt-4">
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
                                        </span>

                                        <span className="mt-3 text-xs font-semibold text-kita-green-700 group-hover:underline">
                                            Baca selengkapnya →
                                        </span>
                                    </Link>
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
                                title={t('home.posts_title')}
                                accent={t('home.posts_accent')}
                                align="left"
                                action={
                                    <Link
                                        href={blogIndex()}
                                        className="rounded-full border border-kita-navy-200 px-5 py-2.5 text-sm font-semibold text-kita-navy-800 transition-colors hover:border-kita-green-500"
                                    >
                                        {t('home.posts_all')}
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
                                        <div className="flex flex-wrap items-center gap-2">
                                            {post.category && (
                                                <span className="inline-block rounded-full bg-kita-green-100 px-3 py-1 text-xs font-semibold text-kita-green-700">
                                                    {post.category.name}
                                                </span>
                                            )}
                                            {post.isVideo && <VideoBadge />}
                                        </div>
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
                                                ` · ${t('common.reading_minutes', { count: post.readingMinutes })}`}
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
                                {t('home.cta_title')}
                            </h2>
                            <p className="mt-1.5 text-sm text-kita-navy-100">
                                {t('home.cta_lead')}
                            </p>
                        </div>

                        <Link
                            href={register()}
                            className="rounded-full bg-kita-green-500 px-7 py-3 text-sm font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                        >
                            {t('home.cta_register')}
                        </Link>
                    </div>
                </div>
            </section>
        </>
    );
}

Home.layout = (page: React.ReactNode) => <PublicLayout>{page}</PublicLayout>;
