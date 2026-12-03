import { Link } from '@inertiajs/react';
import {
    ArrowLeft,
    Calendar,
    ChevronLeft,
    ChevronRight,
    MapPin,
    X,
} from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { MediaImage } from '@/components/public/media-image';
import PublicLayout from '@/layouts/public-layout';
import { formatDate } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { mediaUrl } from '@/lib/media';
import { index as galleryIndex } from '@/routes/gallery';

interface Photo {
    id: number;
    path: string;
    caption: string | null;
}

interface Album {
    title: string;
    slug: string;
    description: string | null;
    heldOn: string | null;
    location: string | null;
    schemeName: string | null;
}

export default function GalleryShow({
    album,
    photos,
}: {
    album: Album;
    photos: Photo[];
}) {
    const { t } = useTranslation();

    /** Indeks foto yang sedang dibuka besar; null berarti penampil tertutup. */
    const [dibuka, setDibuka] = useState<number | null>(null);

    const tutup = useCallback(() => setDibuka(null), []);

    const geser = useCallback(
        (langkah: number) =>
            setDibuka((kini) =>
                kini === null
                    ? null
                    : // Berputar: dari foto terakhir maju kembali ke yang
                      // pertama, bukan mentok tanpa penjelasan.
                      (kini + langkah + photos.length) % photos.length,
            ),
        [photos.length],
    );

    /*
     * Papan ketik ditangani selama penampil terbuka.
     *
     * Tanpa Esc, satu-satunya jalan keluar adalah tombol silang yang
     * ukurannya kecil di ponsel; tanpa panah, menelusuri album berisi
     * puluhan foto berarti mengarahkan kursor ke tepi layar berkali-kali.
     */
    useEffect(() => {
        if (dibuka === null) {
            return;
        }

        const tekan = (peristiwa: KeyboardEvent) => {
            if (peristiwa.key === 'Escape') {
                tutup();
            } else if (peristiwa.key === 'ArrowRight') {
                geser(1);
            } else if (peristiwa.key === 'ArrowLeft') {
                geser(-1);
            }
        };

        window.addEventListener('keydown', tekan);

        /*
         * Halaman di belakang dikunci. Dibiarkan, menggulir di atas
         * penampil justru menggerakkan daftar foto di baliknya, dan
         * setelah ditutup pengunjung mendarat di tempat yang sama sekali
         * berbeda dari tempat ia membuka fotonya.
         */
        const gulirSemula = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        return () => {
            window.removeEventListener('keydown', tekan);
            document.body.style.overflow = gulirSemula;
        };
    }, [dibuka, geser, tutup]);

    const tombolTutup = useRef<HTMLButtonElement>(null);

    useEffect(() => {
        if (dibuka !== null) {
            tombolTutup.current?.focus();
        }
    }, [dibuka]);

    const foto = dibuka === null ? null : photos[dibuka];

    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <Link
                        href={galleryIndex()}
                        className="inline-flex items-center gap-2 text-sm text-kita-navy-100 hover:text-white"
                    >
                        <ArrowLeft className="size-4" aria-hidden />
                        {t('gallery.back')}
                    </Link>

                    <h1 className="mt-4 text-3xl font-bold text-white">
                        {album.title}
                    </h1>

                    {album.schemeName && (
                        <p className="mt-2 text-sm font-medium text-kita-green-400">
                            {album.schemeName}
                        </p>
                    )}

                    <dl className="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm text-kita-navy-100">
                        {album.heldOn && (
                            <div className="flex items-center gap-2">
                                <Calendar className="size-4" aria-hidden />
                                <dd>
                                    {t('gallery.held_on', {
                                        date: formatDate(album.heldOn),
                                    })}
                                </dd>
                            </div>
                        )}
                        {album.location && (
                            <div className="flex items-center gap-2">
                                <MapPin className="size-4" aria-hidden />
                                <dd>{album.location}</dd>
                            </div>
                        )}
                    </dl>

                    {album.description && (
                        <p className="mt-4 max-w-3xl text-sm text-kita-navy-100">
                            {album.description}
                        </p>
                    )}
                </div>
            </div>

            <div className="bg-white py-12">
                <div className="mx-auto max-w-6xl px-4">
                    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {photos.map((photo, urutan) => (
                            <li key={photo.id}>
                                <button
                                    type="button"
                                    onClick={() => setDibuka(urutan)}
                                    className="group block w-full overflow-hidden rounded-xl border border-kita-navy-100 text-left"
                                    aria-label={t('gallery.photo_position', {
                                        position: urutan + 1,
                                        total: photos.length,
                                    })}
                                >
                                    <MediaImage
                                        path={photo.path}
                                        alt={
                                            photo.caption ??
                                            t('gallery.photo_alt', {
                                                title: album.title,
                                            })
                                        }
                                        width={640}
                                        height={428}
                                        priority={urutan < 3}
                                        className="aspect-[3/2] w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                    />
                                    {photo.caption && (
                                        <span className="block px-4 py-3 text-xs text-kita-navy-500">
                                            {photo.caption}
                                        </span>
                                    )}
                                </button>
                            </li>
                        ))}
                    </ul>
                </div>
            </div>

            {foto && (
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label={album.title}
                    className="fixed inset-0 z-50 flex flex-col bg-kita-navy-950/95 p-4"
                    onClick={tutup}
                >
                    <div className="flex items-center justify-between text-sm text-white">
                        <span>
                            {t('gallery.photo_position', {
                                position: (dibuka ?? 0) + 1,
                                total: photos.length,
                            })}
                        </span>
                        <button
                            ref={tombolTutup}
                            type="button"
                            onClick={tutup}
                            aria-label={t('gallery.close')}
                            className="rounded-full p-2 hover:bg-white/10"
                        >
                            <X className="size-5" aria-hidden />
                        </button>
                    </div>

                    {/*
                     * Klik pada gambar tidak menutup penampil — hanya klik
                     * pada latarnya. Tanpa penghentian ini, mengetuk foto
                     * untuk melihatnya lebih dekat justru membuangnya.
                     */}
                    <div
                        className="flex min-h-0 flex-1 items-center justify-center gap-3"
                        onClick={(peristiwa) => peristiwa.stopPropagation()}
                    >
                        {photos.length > 1 && (
                            <button
                                type="button"
                                onClick={() => geser(-1)}
                                aria-label={t('gallery.previous')}
                                className="rounded-full p-2 text-white hover:bg-white/10"
                            >
                                <ChevronLeft className="size-6" aria-hidden />
                            </button>
                        )}

                        <img
                            src={mediaUrl(foto.path) ?? ''}
                            alt={
                                foto.caption ??
                                t('gallery.photo_alt', { title: album.title })
                            }
                            className="max-h-full min-h-0 max-w-full object-contain"
                        />

                        {photos.length > 1 && (
                            <button
                                type="button"
                                onClick={() => geser(1)}
                                aria-label={t('gallery.next')}
                                className="rounded-full p-2 text-white hover:bg-white/10"
                            >
                                <ChevronRight className="size-6" aria-hidden />
                            </button>
                        )}
                    </div>

                    {foto.caption && (
                        <p className="pt-3 text-center text-sm text-kita-navy-100">
                            {foto.caption}
                        </p>
                    )}
                </div>
            )}
        </>
    );
}

GalleryShow.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
