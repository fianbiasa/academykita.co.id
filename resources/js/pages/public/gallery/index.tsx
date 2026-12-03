import { Link } from '@inertiajs/react';
import { Calendar, Images, MapPin } from 'lucide-react';
import { EmptyState } from '@/components/public/empty-state';
import { MediaImage } from '@/components/public/media-image';
import { Section } from '@/components/public/section';
import PublicLayout from '@/layouts/public-layout';
import { formatDate } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { show as albumRoute } from '@/routes/gallery';

interface Album {
    title: string;
    slug: string;
    description: string | null;
    heldOn: string | null;
    location: string | null;
    schemeName: string | null;
    photosCount: number;
    coverPath: string | null;
}

export default function GalleryIndex({ albums }: { albums: Album[] }) {
    const { t } = useTranslation();

    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        {t('gallery.heading')}
                    </h1>
                    <p className="mt-2 max-w-3xl text-sm text-kita-navy-100">
                        {t('gallery.lead')}
                    </p>
                </div>
            </div>

            <Section title={t('gallery.list_title')} subtitle="Our Gallery">
                {albums.length > 0 ? (
                    <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {albums.map((album) => (
                            <Link
                                key={album.slug}
                                href={albumRoute(album.slug)}
                                className="group block overflow-hidden rounded-xl border border-kita-navy-100 bg-white transition-colors hover:border-kita-green-600"
                            >
                                <MediaImage
                                    path={album.coverPath}
                                    alt={t('gallery.cover_alt', {
                                        title: album.title,
                                    })}
                                    width={640}
                                    height={428}
                                    className="aspect-[3/2] w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                />

                                <div className="p-5">
                                    <h2 className="font-semibold text-kita-navy-900 group-hover:text-kita-green-700">
                                        {album.title}
                                    </h2>

                                    {album.schemeName && (
                                        <p className="mt-1 text-xs font-medium text-kita-green-700">
                                            {album.schemeName}
                                        </p>
                                    )}

                                    <dl className="mt-3 space-y-1.5 text-xs text-kita-navy-500">
                                        {album.heldOn && (
                                            <div className="flex items-center gap-2">
                                                <Calendar
                                                    className="size-3.5 shrink-0"
                                                    aria-hidden
                                                />
                                                <dd>
                                                    {t('gallery.held_on', {
                                                        date: formatDate(
                                                            album.heldOn,
                                                        ),
                                                    })}
                                                </dd>
                                            </div>
                                        )}
                                        {album.location && (
                                            <div className="flex items-center gap-2">
                                                <MapPin
                                                    className="size-3.5 shrink-0"
                                                    aria-hidden
                                                />
                                                <dd>{album.location}</dd>
                                            </div>
                                        )}
                                        <div className="flex items-center gap-2">
                                            <Images
                                                className="size-3.5 shrink-0"
                                                aria-hidden
                                            />
                                            <dd>
                                                {t('gallery.photos_count', {
                                                    count: album.photosCount,
                                                })}
                                            </dd>
                                        </div>
                                    </dl>
                                </div>
                            </Link>
                        ))}
                    </div>
                ) : (
                    <EmptyState
                        title={t('gallery.empty_title')}
                        description={t('gallery.empty_description')}
                    />
                )}
            </Section>
        </>
    );
}

GalleryIndex.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
