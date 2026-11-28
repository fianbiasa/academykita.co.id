import { Deferred, Link, usePage } from '@inertiajs/react';
import { Award, CalendarDays, GraduationCap, Handshake, Layers, Users, Wallet } from 'lucide-react';
import { BatchCard } from '@/components/public/batch-card';
import { EmptyState } from '@/components/public/empty-state';
import { DisplayHeading, FeatureMark, InfoPill } from '@/components/public/info-pill';
import { Seo } from '@/components/public/seo';
import { SchemeCard } from '@/components/public/scheme-card';
import { Section } from '@/components/public/section';
import { SkeletonGrid } from '@/components/public/skeleton-grid';
import PublicLayout from '@/layouts/public-layout';
import { index as batchIndex } from '@/routes/batches';
import { index as blogIndex, show as blogShow } from '@/routes/blog';
import { index as corporateIndex } from '@/routes/corporate';
import { index as schemeIndex } from '@/routes/schemes';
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

interface Partner {
    name: string;
    type: string;
    website: string | null;
}

interface HomeProps {
    fields: Field[];
    featuredSchemes?: SchemeCardData[];
    upcomingBatches?: BatchCardData[];
    testimonials?: Testimonial[];
    partners?: Partner[];
    latestPosts?: PostCard[];
    stats: { schemes: number; fields: number; openBatches: number };
}

const CORE_VALUES = [
    { letter: 'K', title: 'Kompeten', description: 'Mengedepankan kualitas & keahlian tinggi' },
    { letter: 'I', title: 'Inovatif', description: 'Memperbarui metode sesuai teknologi' },
    { letter: 'T', title: 'Terpercaya', description: 'Menjaga integritas proses pembelajaran' },
    { letter: 'A', title: 'Adaptif', description: 'Menyesuaikan diri dengan pasar kerja' },
];

const ADVANTAGES = [
    {
        icon: GraduationCap,
        title: 'Kurikulum Aplikatif',
        description: '70% berbasis praktik lapangan nyata, bukan sekadar teori kelas.',
    },
    {
        icon: Award,
        title: 'Sertifikasi Resmi',
        description: 'Pengakuan formal atas kompetensi yang telah diraih.',
    },
    {
        icon: Users,
        title: 'Mentor Berpengalaman',
        description: 'Diajar langsung oleh praktisi yang bertahun-tahun di bidangnya.',
    },
    {
        icon: Handshake,
        title: 'Networking Luas',
        description: 'Akses ke komunitas profesional dan mitra perusahaan se-Indonesia.',
    },
];

export default function Home({
    fields,
    featuredSchemes,
    upcomingBatches,
    testimonials,
    partners,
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

            <section className="bg-kita-navy-950 text-white">
                <div className="mx-auto max-w-6xl px-4 py-20 md:py-28">
                    <p className="text-sm font-medium tracking-wide text-kita-gold-500 uppercase">
                        Tempat Uji Kompetensi &amp; Lembaga Pelatihan
                    </p>
                    <DisplayHeading className="mt-4 max-w-3xl text-white">
                        Kompetensi K3 Diakui Industri
                    </DisplayHeading>
                    <p className="mt-5 max-w-2xl text-base text-kita-navy-100">
                        Pelatihan dan uji kompetensi untuk perorangan maupun perusahaan. Kurikulum
                        70% praktik, diajar praktisi lapangan, bersertifikat BNSP dan Kemnaker.
                    </p>

                    <div className="mt-10 grid max-w-2xl gap-4 sm:grid-cols-2">
                        <InfoPill
                            icon={Layers}
                            label="Skema Sertifikasi"
                            value={`${stats.schemes} Program`}
                            caption="Tiga bidang unggulan"
                        />
                        <InfoPill
                            icon={CalendarDays}
                            label="Jadwal Mendatang"
                            value={`${stats.openBatches} Batch`}
                            caption="Pendaftaran dibuka"
                        />
                    </div>

                    <div className="mt-8 flex flex-wrap gap-3">
                        <Link
                            href={schemeIndex()}
                            className="rounded-full bg-kita-gold-500 px-7 py-3 text-sm font-bold text-kita-navy-950 transition-colors hover:bg-kita-gold-600"
                        >
                            Lihat Program Pelatihan
                        </Link>
                        <Link
                            href={batchIndex()}
                            className="rounded-full border-2 border-white/30 px-7 py-3 text-sm font-bold text-white transition-colors hover:border-kita-gold-500 hover:text-kita-gold-500"
                        >
                            Jadwal Terdekat
                        </Link>
                    </div>

                </div>
            </section>

            <div className="border-b border-kita-navy-100 bg-white">
                <div className="mx-auto grid max-w-6xl gap-6 px-4 py-8 sm:grid-cols-3">
                    <FeatureMark icon={Users} title="Pengajar" subtitle="Berpengalaman" />
                    <FeatureMark icon={Award} title="Materi" subtitle="Terupdate" />
                    <FeatureMark icon={GraduationCap} title="Kompetensi" subtitle="Teruji" />
                </div>
            </div>

            <Section
                title="Bidang Pelatihan Unggulan"
                subtitle="Training Specialty Areas"
                description="Tiga bidang keahlian yang menjadi fokus KITA, masing-masing dengan skema sertifikasi yang diakui secara nasional."
            >
                <div className="grid gap-5 md:grid-cols-3">
                    {fields.map((field) => (
                        <Link
                            key={field.slug}
                            href={schemeIndex({ query: { bidang: field.slug } })}
                            className="group rounded-xl border border-kita-navy-100 bg-white p-6 transition-shadow hover:shadow-lg"
                        >
                            <h3 className="text-lg font-semibold text-kita-navy-900 group-hover:text-kita-sky-700">
                                {field.name}
                            </h3>
                            {field.description && (
                                <p className="mt-3 text-sm text-kita-navy-500">
                                    {field.description}
                                </p>
                            )}
                            <p className="mt-4 text-sm font-medium text-kita-gold-700">
                                {field.schemesCount} skema pelatihan
                            </p>
                        </Link>
                    ))}
                </div>
            </Section>

            <Section
                title="Program Unggulan"
                subtitle="Featured Programs"
                action={
                    <Link
                        href={schemeIndex()}
                        className="text-sm font-semibold text-kita-sky-700 hover:text-kita-gold-700"
                    >
                        Lihat semua program →
                    </Link>
                }
            >
                <Deferred data="featuredSchemes" fallback={<SkeletonGrid count={6} />}>
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {(featuredSchemes ?? []).map((scheme) => (
                            <SchemeCard key={scheme.code} scheme={scheme} />
                        ))}
                    </div>
                </Deferred>
            </Section>

            <Section
                title="Jadwal Terdekat"
                subtitle="Upcoming Batches"
                action={
                    <Link
                        href={batchIndex()}
                        className="text-sm font-semibold text-kita-sky-700 hover:text-kita-gold-700"
                    >
                        Lihat semua jadwal →
                    </Link>
                }
            >
                <Deferred data="upcomingBatches" fallback={<SkeletonGrid count={4} />}>
                    {(upcomingBatches ?? []).length > 0 ? (
                        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {(upcomingBatches ?? []).map((batch) => (
                                <BatchCard key={batch.code} batch={batch} />
                            ))}
                        </div>
                    ) : (
                        <EmptyState
                            title="Belum ada jadwal yang dibuka"
                            description="Jadwal batch terdekat akan diumumkan di halaman ini. Hubungi kami untuk permintaan jadwal khusus."
                        />
                    )}
                </Deferred>
            </Section>

            <Section
                title="Mengapa Memilih KITA?"
                subtitle="Why Choose KITA?"
                tone="dark"
            >
                <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    {ADVANTAGES.map((item) => (
                        <div
                            key={item.title}
                            className="rounded-xl border border-white/10 bg-white/5 p-6"
                        >
                            <item.icon className="size-7 text-kita-gold-500" aria-hidden />
                            <h3 className="mt-4 text-base font-semibold text-white">
                                {item.title}
                            </h3>
                            <p className="mt-2 text-sm text-kita-navy-100">{item.description}</p>
                        </div>
                    ))}
                </div>

                <div className="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {CORE_VALUES.map((value) => (
                        <div
                            key={value.letter}
                            className="rounded-xl border border-white/10 p-5 text-center"
                        >
                            <p className="text-3xl font-bold text-kita-gold-500">{value.letter}</p>
                            <p className="mt-1 text-sm font-semibold text-kita-sky-300 uppercase">
                                {value.title}
                            </p>
                            <p className="mt-2 text-xs text-kita-navy-100">{value.description}</p>
                        </div>
                    ))}
                </div>
            </Section>

            <Deferred data="testimonials" fallback={<></>}>
                {(testimonials ?? []).length > 0 ? (
                    <Section title="Kata Alumni" subtitle="Testimonials">
                        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            {(testimonials ?? []).map((item, index) => (
                                <figure
                                    key={index}
                                    className="rounded-xl border border-kita-navy-100 bg-white p-6"
                                >
                                    <blockquote className="text-sm leading-relaxed text-kita-navy-700">
                                        “{item.content}”
                                    </blockquote>
                                    <figcaption className="mt-4 border-t border-kita-navy-100 pt-4">
                                        <p className="text-sm font-semibold text-kita-navy-900">
                                            {item.name}
                                        </p>
                                        <p className="text-xs text-kita-navy-500">
                                            {[item.job_title, item.company_name]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                    </figcaption>
                                </figure>
                            ))}
                        </div>
                    </Section>
                ) : null}
            </Deferred>

            <Deferred data="latestPosts" fallback={<></>}>
                {(latestPosts ?? []).length > 0 ? (
                    <Section
                        title="Artikel Terbaru"
                        subtitle="From the Blog"
                        action={
                            <Link
                                href={blogIndex()}
                                className="text-sm font-semibold text-kita-sky-700 hover:text-kita-gold-700"
                            >
                                Lihat semua artikel →
                            </Link>
                        }
                    >
                        <div className="grid gap-5 md:grid-cols-3">
                            {(latestPosts ?? []).map((post) => (
                                <Link
                                    key={post.slug}
                                    href={blogShow(post.slug)}
                                    className="group rounded-xl border border-kita-navy-100 bg-white p-5 transition-shadow hover:shadow-lg"
                                >
                                    {post.category && (
                                        <span className="text-xs font-medium text-kita-sky-600">
                                            {post.category.name}
                                        </span>
                                    )}
                                    <h3 className="mt-2 line-clamp-2 text-base font-semibold text-kita-navy-900 group-hover:text-kita-sky-700">
                                        {post.title}
                                    </h3>
                                    {post.excerpt && (
                                        <p className="mt-2 line-clamp-3 text-sm text-kita-navy-500">
                                            {post.excerpt}
                                        </p>
                                    )}
                                </Link>
                            ))}
                        </div>
                    </Section>
                ) : null}
            </Deferred>

            <section className="bg-kita-navy-900 py-16">
                <div className="mx-auto max-w-4xl px-4 text-center">
                    <h2 className="text-2xl font-bold text-white">
                        Butuh pelatihan untuk tim perusahaan?
                    </h2>
                    <p className="mt-3 text-sm text-kita-navy-100">
                        KITA menyelenggarakan In-House Corporate Training dengan materi, lokasi, dan
                        jadwal yang disesuaikan dengan kebutuhan operasional Anda.
                    </p>
                    <Link
                        href={corporateIndex()}
                        className="mt-7 inline-block rounded-md bg-kita-gold-500 px-6 py-3 text-sm font-semibold text-kita-navy-950 transition-colors hover:bg-kita-gold-600"
                    >
                        Ajukan Permintaan Penawaran
                    </Link>
                </div>
            </section>
        </>
    );
}

Home.layout = (page: React.ReactNode) => <PublicLayout>{page}</PublicLayout>;
