import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import {
    SelectField,
    TextAreaField,
    TextField,
} from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { destroy, store, update } from '@/routes/admin/pages';

interface Page {
    id: number;
    title: string;
    slug: string;
    content: string;
    meta_title: string | null;
    meta_description: string | null;
    status: string;
    statusLabel: string;
    updatedAt: string | null;
}

export default function PageIndex({ pages }: { pages: Page[] }) {
    const [editing, setEditing] = useState<Page | null>(null);
    const [creating, setCreating] = useState(false);

    const closeAll = () => {
        setEditing(null);
        setCreating(false);
    };

    return (
        <>
            <Head title="Halaman Statis" />

            <div className="flex flex-col gap-6 p-4">
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-semibold">
                            Halaman Statis
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Kebijakan privasi, syarat &amp; ketentuan, dan
                            halaman lain
                        </p>
                    </div>
                    <Button
                        onClick={() => {
                            setCreating(true);
                            setEditing(null);
                        }}
                    >
                        Tambah Halaman
                    </Button>
                </div>

                <DataTable
                    rows={pages}
                    rowKey={(row) => row.id}
                    empty="Belum ada halaman statis."
                    columns={[
                        {
                            header: 'Judul',
                            cell: (row) => (
                                <span className="font-medium">{row.title}</span>
                            ),
                        },
                        {
                            header: 'URL',
                            cell: (row) => (
                                <span className="font-mono text-xs">
                                    /{row.slug}
                                </span>
                            ),
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.statusLabel}
                                    tone={
                                        row.status === 'published'
                                            ? 'success'
                                            : 'neutral'
                                    }
                                />
                            ),
                        },
                        {
                            header: 'Diperbarui',
                            cell: (row) => formatDate(row.updatedAt),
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
                                        className="text-sm hover:underline"
                                    >
                                        Ubah
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Hapus halaman "${row.title}"?`,
                                                )
                                            ) {
                                                router.delete(
                                                    destroy(row.id).url,
                                                );
                                            }
                                        }}
                                        className="text-sm text-rose-600 hover:underline"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            ),
                        },
                    ]}
                />

                {(creating || editing) && (
                    <section className="rounded-xl border p-5">
                        <h2 className="text-base font-semibold">
                            {editing
                                ? `Ubah: ${editing.title}`
                                : 'Tambah Halaman'}
                        </h2>
                        {/*
                            key memaksa panel ini dipasang ulang saat baris
                            yang diedit berganti. Seluruh field di sini tak
                            terkendali (defaultValue / defaultChecked), dan
                            nilai itu hanya berlaku saat elemen pertama
                            dipasang. Tanpa key, menekan "Ubah" pada baris
                            lain hanya mengganti judulnya: isiannya tetap
                            milik baris sebelumnya, dan Simpan menuliskannya
                            ke record yang salah.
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
                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <TextField
                                            name="title"
                                            label="Judul"
                                            defaultValue={editing?.title}
                                            error={errors.title}
                                            required
                                        />
                                        <TextField
                                            name="slug"
                                            label="Slug URL"
                                            defaultValue={editing?.slug}
                                            error={errors.slug}
                                            required
                                        />
                                        <SelectField
                                            name="status"
                                            label="Status"
                                            defaultValue={
                                                editing?.status ?? 'draft'
                                            }
                                            options={[
                                                {
                                                    value: 'draft',
                                                    label: 'Draf',
                                                },
                                                {
                                                    value: 'published',
                                                    label: 'Terbit',
                                                },
                                            ]}
                                            error={errors.status}
                                        />
                                    </div>
                                    <TextAreaField
                                        name="content"
                                        label="Isi halaman (HTML)"
                                        rows={12}
                                        mono
                                        defaultValue={editing?.content}
                                        error={errors.content}
                                        required
                                    />
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <TextField
                                            name="meta_title"
                                            label="Meta title"
                                            defaultValue={editing?.meta_title}
                                            error={errors.meta_title}
                                        />
                                        <TextField
                                            name="meta_description"
                                            label="Meta description"
                                            defaultValue={
                                                editing?.meta_description
                                            }
                                            error={errors.meta_description}
                                        />
                                    </div>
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

PageIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Halaman Statis', href: '/admin/halaman' },
        ]}
    >
        {page}
    </AppLayout>
);
