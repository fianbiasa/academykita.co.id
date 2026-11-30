import { Form, Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { TextAreaField, TextField } from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import * as categoryRoutes from '@/routes/admin/taxonomy/categories';
import * as tagRoutes from '@/routes/admin/taxonomy/tags';

interface Category {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    sort_order: number;
    postsCount: number;
}

interface Tag {
    id: number;
    name: string;
    slug: string;
    postsCount: number;
}

export default function TaxonomyIndex({
    categories,
    tags,
}: {
    categories: Category[];
    tags: Tag[];
}) {
    const [editingCategory, setEditingCategory] = useState<Category | null>(
        null,
    );
    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    return (
        <>
            <Head title="Kategori & Tag" />

            <div className="flex flex-col gap-8 p-4">
                <Flash />

                {errors.delete && (
                    <p className="rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800 dark:bg-rose-950 dark:text-rose-300">
                        {errors.delete}
                    </p>
                )}

                <div>
                    <h1 className="text-xl font-semibold">
                        Kategori & Tag Artikel
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Pengelompokan artikel blog
                    </p>
                </div>

                <section className="space-y-4">
                    <h2 className="text-base font-semibold">Kategori</h2>

                    <DataTable
                        rows={categories}
                        rowKey={(row) => row.id}
                        empty="Belum ada kategori."
                        columns={[
                            { header: 'Urutan', cell: (row) => row.sort_order },
                            {
                                header: 'Nama',
                                cell: (row) => (
                                    <span className="font-medium">
                                        {row.name}
                                    </span>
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
                                header: 'Artikel',
                                cell: (row) => row.postsCount,
                            },
                            {
                                header: 'Aksi',
                                className: 'text-right',
                                cell: (row) => (
                                    <div className="flex justify-end gap-2">
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setEditingCategory(row)
                                            }
                                            className="text-sm hover:underline"
                                        >
                                            Ubah
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                if (
                                                    confirm(
                                                        `Hapus kategori "${row.name}"?`,
                                                    )
                                                ) {
                                                    router.delete(
                                                        categoryRoutes.destroy(
                                                            row.id,
                                                        ).url,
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

                    <div className="rounded-xl border p-5">
                        <h3 className="text-sm font-semibold">
                            {editingCategory
                                ? `Ubah kategori: ${editingCategory.name}`
                                : 'Tambah kategori'}
                        </h3>

                        {/*
                            key memaksa form ini dipasang ulang setiap kali
                            kategori yang diedit berganti.

                            Berbeda dari panel admin lain, form ini SELALU
                            ter-mount sejak halaman dibuka — saat itu
                            editingCategory masih null, sehingga "Urutan"
                            terpasang dengan nilai 0. Nilai defaultValue
                            hanya berlaku saat pemasangan pertama, jadi
                            menekan "Ubah" pada kategori berurutan 7 tetap
                            menampilkan 0, dan Simpan menuliskannya kembali
                            sebagai 0 — urutan kategori di situs publik
                            berubah tanpa ada yang menyentuhnya.

                            resetOnSuccess kini selalu aktif: tanpa itu,
                            setelah menyimpan sebuah suntingan judulnya
                            kembali menjadi "Tambah kategori" sementara
                            seluruh isiannya masih terisi data tadi, dan
                            satu klik membuat kategori kembar.
                        */}
                        <Form
                            key={editingCategory?.id ?? 'baru'}
                            {...(editingCategory
                                ? categoryRoutes.update.form(editingCategory.id)
                                : categoryRoutes.store.form())}
                            resetOnSuccess
                            onSuccess={() => setEditingCategory(null)}
                            className="mt-3 space-y-4"
                        >
                            {({ processing, errors: formErrors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <TextField
                                            name="name"
                                            label="Nama"
                                            defaultValue={editingCategory?.name}
                                            error={formErrors.name}
                                            required
                                        />
                                        <TextField
                                            name="slug"
                                            label="Slug"
                                            defaultValue={editingCategory?.slug}
                                            error={formErrors.slug}
                                            required
                                        />
                                        <TextField
                                            name="sort_order"
                                            label="Urutan"
                                            type="number"
                                            min={0}
                                            defaultValue={
                                                editingCategory?.sort_order ?? 0
                                            }
                                            error={formErrors.sort_order}
                                        />
                                    </div>
                                    <TextAreaField
                                        name="description"
                                        label="Deskripsi"
                                        rows={2}
                                        defaultValue={
                                            editingCategory?.description
                                        }
                                        error={formErrors.description}
                                    />
                                    <div className="flex gap-3">
                                        <Button
                                            type="submit"
                                            size="sm"
                                            disabled={processing}
                                        >
                                            {editingCategory
                                                ? 'Simpan'
                                                : 'Tambah'}
                                        </Button>
                                        {editingCategory && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    setEditingCategory(null)
                                                }
                                            >
                                                Batal
                                            </Button>
                                        )}
                                    </div>
                                </>
                            )}
                        </Form>
                    </div>
                </section>

                <section className="space-y-4">
                    <h2 className="text-base font-semibold">Tag</h2>

                    <div className="flex flex-wrap gap-2">
                        {tags.length > 0 ? (
                            tags.map((tag) => (
                                <span
                                    key={tag.id}
                                    className="flex items-center gap-2 rounded-full border px-3 py-1 text-sm"
                                >
                                    {tag.name}
                                    <span className="text-xs text-muted-foreground">
                                        {tag.postsCount}
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Hapus tag "${tag.name}"?`,
                                                )
                                            ) {
                                                router.delete(
                                                    tagRoutes.destroy(tag.id)
                                                        .url,
                                                );
                                            }
                                        }}
                                        aria-label={`Hapus tag ${tag.name}`}
                                        className="text-rose-600 hover:underline"
                                    >
                                        ×
                                    </button>
                                </span>
                            ))
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                Belum ada tag.
                            </p>
                        )}
                    </div>

                    <div className="rounded-xl border p-5">
                        <h3 className="text-sm font-semibold">Tambah tag</h3>
                        <Form
                            {...tagRoutes.store.form()}
                            resetOnSuccess
                            className="mt-3 space-y-4"
                        >
                            {({ processing, errors: formErrors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <TextField
                                            name="name"
                                            label="Nama"
                                            error={formErrors.name}
                                            required
                                        />
                                        <TextField
                                            name="slug"
                                            label="Slug"
                                            error={formErrors.slug}
                                            required
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        size="sm"
                                        disabled={processing}
                                    >
                                        Tambah Tag
                                    </Button>
                                </>
                            )}
                        </Form>
                    </div>
                </section>
            </div>
        </>
    );
}

TaxonomyIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Kategori & Tag', href: '/admin/taksonomi' },
        ]}
    >
        {page}
    </AppLayout>
);
