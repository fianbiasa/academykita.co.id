import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Quote, Star } from 'lucide-react';
import { MediaImage } from '@/components/public/media-image';
import PublicLayout from '@/layouts/public-layout';
import { home } from '@/routes';
import { show as schemeShow } from '@/routes/schemes';
import { show as testimonialShow } from '@/routes/testimonials';

interface Testimonial {
    name: string;
    jobTitle: string | null;
    companyName: string | null;
    content: string;
    rating: number | null;
    photoPath: string | null;
    videoEmbed: string | null;
    schemeName: string | null;
    schemeSlug: string | null;
}

interface Ringkas {
    name: string;
    slug: string;
    jobTitle: string | null;
    companyName: string | null;
    excerpt: string;
    photoPath: string | null;
}

export default function TestimonialShow({
    testimonial,
    lainnya,
}: {
    testimonial: Testimonial;
    lainnya: Ringkas[];
}) {
    const peran = [testimonial.jobTitle, testimonial.companyName]
        .filter(Boolean)
        .join(' · ');

    return (
        <>
            <Head title={`Testimoni ${testimonial.name}`} />

            <div className="bg-kita-navy-950 py-12">
                <div className="mx-auto max-w-4xl px-4">
                    <Link
                        href={home()}
                        className="inline-flex items-center gap-1.5 text-sm text-kita-navy-100 hover:text-white"
                    >
                        <ArrowLeft className="size-4" aria-hidden />
                        Beranda
                    </Link>
                    <h1 className="mt-4 text-3xl font-bold text-white">
                        {testimonial.name}
                    </h1>
                    {peran && (
                        <p className="mt-1 text-sm text-kita-navy-100">
                            {peran}
                        </p>
                    )}
                </div>
            </div>

            <div className="mx-auto max-w-4xl px-4 py-12">
                {/*
                    Pemutar dibangun dari alamat sematan yang sudah
                    diterjemahkan server. Tidak ada tautan mentah milik
                    staf yang dirender langsung di sini.
                */}
                {testimonial.videoEmbed && (
                    <div className="mb-10 overflow-hidden rounded-2xl border border-kita-navy-100 bg-black">
                        <div className="aspect-video">
                            <iframe
                                src={testimonial.videoEmbed}
                                title={`Video testimoni ${testimonial.name}`}
                                className="size-full"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                referrerPolicy="strict-origin-when-cross-origin"
                                allowFullScreen
                            />
                        </div>
                    </div>
                )}

                <div className="flex flex-wrap items-center gap-4">
                    {testimonial.photoPath ? (
                        <MediaImage
                            path={testimonial.photoPath}
                            alt={testimonial.name}
                            width={128}
                            height={128}
                            className="size-16 rounded-full object-cover"
                        />
                    ) : (
                        <span className="flex size-16 items-center justify-center rounded-full bg-kita-green-100 text-xl font-bold text-kita-green-700">
                            {testimonial.name.charAt(0)}
                        </span>
                    )}

                    {testimonial.rating !== null && (
                        <span
                            className="flex items-center gap-0.5"
                            aria-label={`Rating ${testimonial.rating} dari 5`}
                        >
                            {Array.from({ length: 5 }, (_, i) => (
                                <Star
                                    key={i}
                                    className={`size-4 ${
                                        i < (testimonial.rating ?? 0)
                                            ? 'fill-kita-green-500 text-kita-green-500'
                                            : 'text-kita-navy-200'
                                    }`}
                                    aria-hidden
                                />
                            ))}
                        </span>
                    )}
                </div>

                <blockquote className="relative mt-6 text-lg leading-relaxed text-kita-navy-800">
                    <Quote
                        className="absolute -top-2 -left-1 size-8 text-kita-green-200"
                        aria-hidden
                    />
                    <p className="relative pl-8 whitespace-pre-line">
                        {testimonial.content}
                    </p>
                </blockquote>

                {testimonial.schemeName && testimonial.schemeSlug && (
                    <p className="mt-8 border-t border-kita-navy-100 pt-6 text-sm text-kita-navy-600">
                        Mengikuti pelatihan{' '}
                        <Link
                            href={schemeShow(testimonial.schemeSlug)}
                            className="font-semibold text-kita-green-700 hover:underline"
                        >
                            {testimonial.schemeName}
                        </Link>
                    </p>
                )}

                {lainnya.length > 0 && (
                    <section className="mt-12 border-t border-kita-navy-100 pt-10">
                        <h2 className="text-lg font-bold text-kita-navy-900">
                            Testimoni lainnya
                        </h2>

                        <div className="mt-5 grid gap-4 sm:grid-cols-3">
                            {lainnya.map((item) => (
                                <Link
                                    key={item.slug}
                                    href={testimonialShow(item.slug)}
                                    className="rounded-2xl border border-kita-navy-100 p-5 transition-colors hover:border-kita-green-500"
                                >
                                    <p className="text-sm leading-relaxed text-kita-navy-700">
                                        “{item.excerpt}”
                                    </p>
                                    <p className="mt-3 text-sm font-semibold text-kita-navy-900">
                                        {item.name}
                                    </p>
                                    <p className="text-xs text-kita-navy-500">
                                        {[item.jobTitle, item.companyName]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </>
    );
}

TestimonialShow.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
