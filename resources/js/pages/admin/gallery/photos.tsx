import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Flash } from '@/components/admin/flash';
import { ImageHint } from '@/components/admin/image-hint';
import { MediaImage } from '@/components/public/media-image';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { hapus } from '@/lib/kirim';
import { layout, surface, text } from '@/lib/theme';
import { index as albumsIndex } from '@/routes/admin/gallery/albums';
import { destroy, store, update } from '@/routes/admin/gallery/photos';

interface Photo {
    id: number;
    path: string;
    caption: string | null;
    sortOrder: number;
}

interface Album {
    id: number;
    title: string;
    slug: string;
    heldOn: string | null;
    location: string | null;
    schemeName: string | null;
    isPublished: boolean;
}

export default function GalleryPhotos({
    album,
    photos,
    maxPerUpload,
}: {
    album: Album;
    photos: Photo[];
    maxPerUpload: number;
}) {
    return (
        <>
            <Head title={`Foto: ${album.title}`} />

            <div className={layout.page}>
                <Flash />

                <div>
                    <Link
                        href={albumsIndex()}
                        className={`inline-flex items-center gap-2 ${text.muted} hover:text-ds-blue-600`}
                    >
                        <ArrowLeft className="size-4" aria-hidden />
                        Kembali ke daftar album
                    </Link>

                    <h1 className={`mt-3 ${text.pageTitle}`}>{album.title}</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        {[
                            album.schemeName,
                            album.heldOn ? formatDate(album.heldOn) : null,
                            album.location,
                        ]
                            .filter(Boolean)
                            .join(' · ') || 'Tanpa keterangan pelaksanaan'}
                    </p>
                </div>

                {album.isPublished && photos.length === 0 && (
                    <div className={`${surface.highlight} p-4 ${text.muted}`}>
                        Album ini ditandai terbit tetapi belum berisi foto,
                        sehingga belum tampil di halaman galeri. Unggah
                        fotonya untuk menayangkannya.
                    </div>
                )}

                <div className={`${surface.card} p-5`}>
                    <h2 className={text.sectionTitle}>Unggah foto</h2>

                    <Form
                        {...store.form(album.id)}
                        resetOnSuccess
                        className="mt-4 space-y-4"
                    >
                        {({ processing, progress, errors }) => (
                            <>
                                <div className="space-y-2">
                                    <Label htmlFor="photos">
                                        Pilih foto (bisa banyak sekaligus)
                                    </Label>
                                    <Input
                                        id="photos"
                                        name="photos[]"
                                        type="file"
                                        accept="image/*"
                                        multiple
                                        required
                                    />
                                    <ImageHint
                                        lebar={1600}
                                        tinggi={1067}
                                        maksMb={5}
                                    />
                                    <p className={text.muted}>
                                        Maksimal {maxPerUpload} foto sekali
                                        unggah. Album boleh berisi lebih
                                        banyak — unggah bergelombang.
                                    </p>
                                    <InputError message={errors.photos} />
                                    {/*
                                        Galat per berkas datang dengan kunci
                                        `photos.0`, `photos.1`, dan
                                        seterusnya. Tanpa baris ini, berkas
                                        tunggal yang ditolak karena terlalu
                                        besar membuat seluruh unggahan gagal
                                        tanpa satu kata pun di layar.
                                    */}
                                    {Object.entries(errors)
                                        .filter(([kunci]) =>
                                            kunci.startsWith('photos.'),
                                        )
                                        .map(([kunci, pesan]) => (
                                            <InputError
                                                key={kunci}
                                                message={pesan}
                                            />
                                        ))}
                                </div>

                                {progress && (
                                    <progress
                                        value={progress.percentage}
                                        max="100"
                                        className="w-full"
                                    >
                                        {progress.percentage}%
                                    </progress>
                                )}

                                <Button type="submit" disabled={processing}>
                                    {processing
                                        ? 'Mengunggah…'
                                        : 'Unggah foto'}
                                </Button>
                            </>
                        )}
                    </Form>
                </div>

                <div className={`${surface.card} p-5`}>
                    <h2 className={text.sectionTitle}>
                        Foto dalam album ({photos.length})
                    </h2>

                    {photos.length === 0 ? (
                        <p className={`mt-3 ${text.muted}`}>
                            Belum ada foto. Foto pertama menurut urutan akan
                            dipakai sebagai sampul album.
                        </p>
                    ) : (
                        <ul className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {photos.map((photo, urutan) => (
                                <li
                                    key={photo.id}
                                    className={`${surface.inset} overflow-hidden`}
                                >
                                    <MediaImage
                                        path={photo.path}
                                        alt={
                                            photo.caption ??
                                            `Foto ${urutan + 1} album ${album.title}`
                                        }
                                        width={640}
                                        height={428}
                                        className="aspect-[3/2] w-full object-cover"
                                    />

                                    {urutan === 0 && (
                                        <p className="px-3 pt-3 text-[11px] font-semibold text-ds-blue-600 uppercase">
                                            Sampul album
                                        </p>
                                    )}

                                    <Form
                                        {...update.form([album.id, photo.id])}
                                        className="space-y-3 p-3"
                                    >
                                        {({ processing, errors }) => (
                                            <>
                                                <div className="space-y-1.5">
                                                    <Label
                                                        htmlFor={`caption-${photo.id}`}
                                                    >
                                                        Keterangan
                                                    </Label>
                                                    <Input
                                                        id={`caption-${photo.id}`}
                                                        name="caption"
                                                        defaultValue={
                                                            photo.caption ?? ''
                                                        }
                                                    />
                                                    <InputError
                                                        message={errors.caption}
                                                    />
                                                </div>

                                                <div className="space-y-1.5">
                                                    <Label
                                                        htmlFor={`sort-${photo.id}`}
                                                    >
                                                        Urutan
                                                    </Label>
                                                    <Input
                                                        id={`sort-${photo.id}`}
                                                        name="sort_order"
                                                        type="number"
                                                        min={0}
                                                        defaultValue={
                                                            photo.sortOrder
                                                        }
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.sort_order
                                                        }
                                                    />
                                                </div>

                                                <div className="flex gap-2">
                                                    <Button
                                                        type="submit"
                                                        size="sm"
                                                        disabled={processing}
                                                    >
                                                        Simpan
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => {
                                                            if (
                                                                confirm(
                                                                    'Hapus foto ini?',
                                                                )
                                                            ) {
                                                                hapus(
                                                                    destroy([
                                                                        album.id,
                                                                        photo.id,
                                                                    ]).url,
                                                                );
                                                            }
                                                        }}
                                                    >
                                                        Hapus
                                                    </Button>
                                                </div>
                                            </>
                                        )}
                                    </Form>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </>
    );
}

GalleryPhotos.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
