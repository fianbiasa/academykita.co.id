import { Form, Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { PanelFormulir } from '@/components/admin/panel-formulir';
import {
    CheckboxField,
    TextAreaField,
    TextField,
} from '@/components/admin/resource-field';
import {
    adalahNamaIkon,
    IkonLucide,
} from '@/components/public/ikon-lucide';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { destroy, store, update } from '@/routes/admin/fields';
import { layout, text } from '@/lib/theme';
import { hapus } from '@/lib/kirim';

/**
 * Kolom nama ikon, dengan pratinjau langsung.
 *
 * Tanpa pratinjau, satu-satunya cara mengetahui apakah nama yang
 * diketik benar adalah menyimpannya lalu membuka beranda — dan ketika
 * ikonnya tidak berubah, tidak ada apa pun yang memberi tahu apakah
 * namanya salah, fiturnya rusak, atau keduanya. Itu persis keluhan
 * yang masuk pada 3 Desember 2026.
 *
 * State lokal, dan komponennya ikut dipasang ulang bersama <Form>
 * karena panelnya diberi key — sehingga berpindah baris tidak
 * meninggalkan pratinjau milik baris sebelumnya.
 */
function KolomIkon({
    nilaiAwal,
    error,
}: {
    nilaiAwal: string | null | undefined;
    error?: string;
}) {
    const [nama, setNama] = useState(nilaiAwal ?? '');
    const dikenal = adalahNamaIkon(nama);

    return (
        <div>
            <TextField
                name="icon"
                label="Ikon (nama Lucide)"
                value={nama}
                onChange={setNama}
                error={error}
            />
            <div className="mt-2 flex items-center gap-2">
                <IkonLucide nama={nama} className="size-5 text-ds-ink" />
                <span
                    className={
                        nama === ''
                            ? text.muted
                            : dikenal
                              ? 'text-[13px] text-emerald-600'
                              : 'text-[13px] text-rose-600'
                    }
                >
                    {nama === ''
                        ? 'Kosongkan untuk memakai ikon bawaan.'
                        : dikenal
                          ? 'Nama ikon dikenali.'
                          : `"${nama}" bukan nama ikon Lucide. Salin nama dari lucide.dev, contoh: hard-hat, zap, construction.`}
                </span>
            </div>
        </div>
    );
}

interface Field {
    id: number;
    name: string;
    name_en: string | null;
    slug: string;
    description: string | null;
    icon: string | null;
    sort_order: number;
    is_published: boolean;
    schemesCount: number;
}

export default function FieldIndex({ fields }: { fields: Field[] }) {
    const [editing, setEditing] = useState<Field | null>(null);
    const [creating, setCreating] = useState(false);
    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    const closeAll = () => {
        setEditing(null);
        setCreating(false);
    };

    return (
        <>
            <Head title="Bidang Pelatihan" />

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
                            Bidang Pelatihan
                        </h1>
                        <p className={`mt-1 ${text.muted}`}>
                            Pengelompokan tingkat atas katalog · {fields.length}{' '}
                            bidang
                        </p>
                    </div>
                    <Button
                        onClick={() => {
                            setCreating(true);
                            setEditing(null);
                        }}
                    >
                        Tambah Bidang
                    </Button>
                </div>

                {(creating || editing) && (
                    <PanelFormulir
                        judul={
                            editing ? `Ubah: ${editing.name}` : 'Tambah Bidang'
                        }
                        anakKunci={editing?.id ?? 'baru'}
                    >
                        {/*
 key memaksa panel ini dipasang ulang saat baris
 yang diedit berganti. Seluruh field di sini tak
 terkendali (defaultValue / defaultChecked), dan
 nilai itu hanya berlaku saat elemen pertama
 dipasang. Tanpa key, menekan"Ubah" pada baris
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
                            {({ processing, errors: formErrors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <TextField
                                            name="name"
                                            label="Nama bidang"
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
                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <TextField
                                            name="slug"
                                            label="Slug"
                                            defaultValue={editing?.slug}
                                            error={formErrors.slug}
                                            required
                                        />
                                        <KolomIkon
                                            nilaiAwal={editing?.icon}
                                            error={formErrors.icon}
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
                                    <TextAreaField
                                        name="description"
                                        label="Deskripsi"
                                        rows={3}
                                        defaultValue={editing?.description}
                                        error={formErrors.description}
                                    />
                                    <CheckboxField
                                        name="is_published"
                                        label="Tampilkan di situs publik"
                                        defaultChecked={
                                            editing?.is_published ?? true
                                        }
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
                    </PanelFormulir>
                )}

                <DataTable
                    rows={fields}
                    rowKey={(row) => row.id}
                    empty="Belum ada bidang pelatihan."
                    columns={[
                        { header: 'Urutan', cell: (row) => row.sort_order },
                        {
                            header: 'Ikon',
                            cell: (row) => (
                                <IkonLucide
                                    nama={row.icon}
                                    className="size-5 text-ds-ink"
                                />
                            ),
                        },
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
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={
                                        row.is_published
                                            ? 'Terbit'
                                            : 'Tersembunyi'
                                    }
                                    tone={
                                        row.is_published ? 'success' : 'neutral'
                                    }
                                />
                            ),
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
                                                    `Hapus bidang"${row.name}"?`,
                                                )
                                            ) {
                                                hapus(destroy(row.id).url);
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
            </div>
        </>
    );
}

FieldIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Bidang Pelatihan', href: '/admin/bidang' },
        ]}
    >
        {page}
    </AppLayout>
);
