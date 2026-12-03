import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { PanelFormulir } from '@/components/admin/panel-formulir';
import {
    CheckboxField,
    SelectField,
    TextAreaField,
    TextField,
} from '@/components/admin/resource-field';
import { MediaImage } from '@/components/public/media-image';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { hapus } from '@/lib/kirim';
import { layout, text } from '@/lib/theme';
import { destroy, store, update } from '@/routes/admin/gallery/albums';
import { index as photosIndex } from '@/routes/admin/gallery/photos';

interface Album {
    id: number;
    title: string;
    slug: string;
    description: string | null;
    heldOn: string | null;
    location: string | null;
    trainingSchemeId: number | null;
    schemeName: string | null;
    isPublished: boolean;
    sortOrder: number;
    photosCount: number;
    coverPath: string | null;
}

export default function GalleryAlbumIndex({
    albums,
    schemes,
}: {
    albums: Album[];
    schemes: { id: number; name: string }[];
}) {
    const [editing, setEditing] = useState<Album | null>(null);
    const [creating, setCreating] = useState(false);

    const closeAll = () => {
        setEditing(null);
        setCreating(false);
    };

    const schemeOptions = [
        { value: '', label: 'Tidak ditautkan ke skema' },
        ...schemes.map((scheme) => ({
            value: String(scheme.id),
            label: scheme.name,
        })),
    ];

    return (
        <>
            <Head title="Galeri Pelatihan" />

            <div className={layout.page}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>Galeri Pelatihan</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {albums.length} album dokumentasi
                        </p>
                    </div>
                    <Button
                        onClick={() => {
                            setCreating(true);
                            setEditing(null);
                        }}
                    >
                        Tambah Album
                    </Button>
                </div>

                {(creating || editing) && (
                    <PanelFormulir
                        judul={
                            editing ? `Ubah: ${editing.title}` : 'Tambah Album'
                        }
                        anakKunci={editing?.id ?? 'baru'}
                    >
                        {/*
                            key sama alasannya seperti pada halaman mitra:
                            seluruh field di sini tak terkendali, sehingga
                            berpindah baris tanpa memasang ulang panelnya
                            akan menuliskan isian baris sebelumnya ke
                            record yang salah.
                        */}
                        <Form
                            key={editing?.id ?? 'baru'}
                            {...(editing
                                ? update.form(editing.id)
                                : store.form())}
                            resetOnSuccess={!editing}
                            onSuccess={closeAll}
                            className="mt-4 space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <TextField
                                        name="title"
                                        label="Judul album"
                                        defaultValue={editing?.title}
                                        error={errors.title}
                                        required
                                    />
                                    <TextAreaField
                                        name="description"
                                        label="Deskripsi"
                                        rows={3}
                                        defaultValue={editing?.description}
                                        error={errors.description}
                                    />
                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <TextField
                                            name="held_on"
                                            label="Tanggal pelaksanaan"
                                            type="date"
                                            defaultValue={editing?.heldOn}
                                            error={errors.held_on}
                                        />
                                        <TextField
                                            name="location"
                                            label="Tempat"
                                            defaultValue={editing?.location}
                                            error={errors.location}
                                        />
                                        <SelectField
                                            name="training_scheme_id"
                                            label="Skema pelatihan"
                                            defaultValue={
                                                editing?.trainingSchemeId ===
                                                    null ||
                                                editing?.trainingSchemeId ===
                                                    undefined
                                                    ? ''
                                                    : String(
                                                          editing.trainingSchemeId,
                                                      )
                                            }
                                            options={schemeOptions}
                                            error={errors.training_scheme_id}
                                        />
                                    </div>
                                    <div className="flex flex-wrap items-end gap-6">
                                        <TextField
                                            name="sort_order"
                                            label="Urutan"
                                            type="number"
                                            min={0}
                                            defaultValue={
                                                editing?.sortOrder ?? 0
                                            }
                                            error={errors.sort_order}
                                        />
                                        <CheckboxField
                                            name="is_published"
                                            label="Tampilkan di halaman galeri"
                                            defaultChecked={
                                                editing?.isPublished ?? true
                                            }
                                        />
                                    </div>
                                    <p className={text.muted}>
                                        Album tanpa foto tidak pernah tampil di
                                        halaman publik, meskipun ditandai
                                        terbit.
                                    </p>
                                    <div className="flex gap-3">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {editing ? 'Simpan' : 'Tambah'}
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={closeAll}
                                        >
                                            Batal
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </PanelFormulir>
                )}

                <DataTable
                    rows={albums}
                    rowKey={(row) => row.id}
                    empty="Belum ada album dokumentasi."
                    columns={[
                        {
                            header: 'Album',
                            cell: (row) => (
                                <div className="flex items-center gap-3">
                                    <MediaImage
                                        path={row.coverPath}
                                        alt={`Sampul album ${row.title}`}
                                        width={96}
                                        height={64}
                                        fallback="—"
                                        className="h-10 w-15 shrink-0 rounded-md object-cover"
                                    />
                                    <div>
                                        <p className="font-medium">
                                            {row.title}
                                        </p>
                                        <p className={text.muted}>
                                            {row.schemeName ?? 'Tanpa skema'}
                                        </p>
                                    </div>
                                </div>
                            ),
                        },
                        {
                            header: 'Pelaksanaan',
                            cell: (row) => (
                                <div>
                                    <p>
                                        {row.heldOn
                                            ? formatDate(row.heldOn)
                                            : '-'}
                                    </p>
                                    <p className={text.muted}>
                                        {row.location ?? '-'}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Foto',
                            cell: (row) => `${row.photosCount} foto`,
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={
                                        !row.isPublished
                                            ? 'Tersembunyi'
                                            : row.photosCount === 0
                                              ? 'Terbit, belum berfoto'
                                              : 'Terbit'
                                    }
                                    tone={
                                        row.isPublished && row.photosCount > 0
                                            ? 'success'
                                            : 'neutral'
                                    }
                                />
                            ),
                        },
                        {
                            header: 'Aksi',
                            className: 'text-right',
                            cell: (row) => (
                                <div className="flex justify-end gap-2">
                                    <Link
                                        href={photosIndex(row.id)}
                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                                    >
                                        Kelola foto
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setEditing(row);
                                            setCreating(false);
                                        }}
                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                                    >
                                        Ubah
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Hapus album "${row.title}" beserta ${row.photosCount} fotonya?`,
                                                )
                                            ) {
                                                hapus(destroy(row.id).url);
                                            }
                                        }}
                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-rose-600 transition-colors hover:bg-rose-50"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

GalleryAlbumIndex.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
