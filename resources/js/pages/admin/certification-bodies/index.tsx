import { Form, Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { TextAreaField, TextField } from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { destroy, store, update } from '@/routes/admin/certification-bodies';
import { layout, surface, text } from '@/lib/theme';

interface Body {
    id: number;
    name: string;
    name_en: string | null;
    slug: string;
    description: string | null;
    sort_order: number;
    schemesCount: number;
}

export default function CertificationBodyIndex({ bodies }: { bodies: Body[] }) {
    const [editing, setEditing] = useState<Body | null>(null);
    const [creating, setCreating] = useState(false);
    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    const closeAll = () => {
        setEditing(null);
        setCreating(false);
    };

    return (
        <>
            <Head title="Lembaga Sertifikasi" />

            <div className={`${layout.page}`}>
                <Flash />

                {errors.delete && (
                    <p className="rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800">
                        {errors.delete}
                    </p>
                )}

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>
                            Lembaga Sertifikasi
                        </h1>
                        <p className={`mt-1 ${text.muted}`}>
                            Penerbit sertifikat yang dipilih tiap skema
                            pelatihan · {bodies.length} lembaga
                        </p>
                    </div>
                    <Button
                        onClick={() => {
                            setCreating(true);
                            setEditing(null);
                        }}
                    >
                        Tambah Lembaga
                    </Button>
                </div>

                <DataTable
                    rows={bodies}
                    rowKey={(row) => row.id}
                    empty="Belum ada lembaga sertifikasi."
                    columns={[
                        { header: 'Urutan', cell: (row) => row.sort_order },
                        {
                            header: 'Nama',
                            cell: (row) => (
                                <div>
                                    <p className="font-medium">{row.name}</p>
                                    {row.name_en && (
                                        <p className="text-xs text-muted-foreground italic">
                                            {row.name_en}
                                        </p>
                                    )}
                                </div>
                            ),
                        },
                        {
                            header: 'Slug',
                            cell: (row) => (
                                <span className="font-mono text-xs">
                                    {row.slug}
                                </span>
                            ),
                        },
                        {
                            header: 'Skema',
                            cell: (row) => `${row.schemesCount} skema`,
                        },
                        {
                            header: 'Aksi',
                            className: 'text-right',
                            cell: (row) => (
                                <div className="flex justify-end gap-2">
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
                                                    `Hapus lembaga "${row.name}"?`,
                                                )
                                            ) {
                                                router.delete(
                                                    destroy(row.id).url,
                                                );
                                            }
                                        }}
                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-rose-ink transition-colors hover:bg-ds-rose"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            ),
                        },
                    ]}
                />

                {(creating || editing) && (
                    <section className={`${surface.card} p-5`}>
                        <h2 className={`${text.sectionTitle}`}>
                            {editing
                                ? `Ubah: ${editing.name}`
                                : 'Tambah Lembaga'}
                        </h2>
                        {/*
                            key memaksa panel ini dipasang ulang saat baris
                            yang diedit berganti. Seluruh field di sini tak
                            terkendali (defaultValue), dan nilai itu hanya
                            berlaku saat elemen pertama dipasang. Tanpa key,
                            menekan "Ubah" pada baris lain hanya mengganti
                            judulnya: isiannya tetap milik baris sebelumnya,
                            dan Simpan menuliskannya ke record yang salah.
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
                            {({ processing, errors: formErrors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <TextField
                                            name="name"
                                            label="Nama lembaga"
                                            defaultValue={editing?.name}
                                            error={formErrors.name}
                                            required
                                        />
                                        <TextField
                                            name="name_en"
                                            label="Nama (Inggris)"
                                            defaultValue={editing?.name_en}
                                            error={formErrors.name_en}
                                        />
                                    </div>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <TextField
                                            name="slug"
                                            label="Slug"
                                            defaultValue={editing?.slug}
                                            error={formErrors.slug}
                                            required
                                        />
                                        <TextField
                                            name="sort_order"
                                            label="Urutan"
                                            type="number"
                                            min={0}
                                            defaultValue={
                                                editing?.sort_order ?? 0
                                            }
                                            error={formErrors.sort_order}
                                        />
                                    </div>
                                    <p className="-mt-1 text-xs text-muted-foreground">
                                        Slug dipakai sebagai penyaring di
                                        halaman daftar skema publik (?lembaga=
                                        {editing?.slug ?? 'bnsp'}). Alamat itu
                                        sudah terindeks mesin pencari — jangan
                                        diubah pada lembaga yang sudah lama
                                        terbit.
                                    </p>
                                    <TextAreaField
                                        name="description"
                                        label="Keterangan"
                                        rows={3}
                                        defaultValue={editing?.description}
                                        error={formErrors.description}
                                    />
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
                    </section>
                )}
            </div>
        </>
    );
}

CertificationBodyIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Lembaga Sertifikasi', href: '/admin/lembaga' },
        ]}
    >
        {page}
    </AppLayout>
);
