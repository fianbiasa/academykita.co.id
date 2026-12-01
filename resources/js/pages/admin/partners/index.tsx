import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import {
    CheckboxField,
    SelectField,
    TextAreaField,
    TextField,
} from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { destroy, store, update } from '@/routes/admin/partners';
import { layout, surface, text } from '@/lib/theme';

interface Partner {
    id: number;
    name: string;
    type: string;
    website: string | null;
    description: string | null;
    mou_number: string | null;
    mou_signed_at: string | null;
    mou_expires_at: string | null;
    mou_scope: string | null;
    is_published: boolean;
    sort_order: number;
    mouIsExpired: boolean;
}

export default function PartnerIndex({
    partners,
    types,
}: {
    partners: Partner[];
    types: { value: string; label: string }[];
}) {
    const [editing, setEditing] = useState<Partner | null>(null);
    const [creating, setCreating] = useState(false);
    const typeLabel = (value: string) =>
        types.find((t) => t.value === value)?.label ?? value;

    const closeAll = () => {
        setEditing(null);
        setCreating(false);
    };

    return (
        <>
            <Head title="Mitra & Kerja Sama" />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>
                            Mitra & Kerja Sama
                        </h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {partners.length} mitra
                        </p>
                    </div>
                    <Button
                        onClick={() => {
                            setCreating(true);
                            setEditing(null);
                        }}
                    >
                        Tambah Mitra
                    </Button>
                </div>

                <DataTable
                    rows={partners}
                    rowKey={(row) => row.id}
                    empty="Belum ada mitra terdaftar."
                    columns={[
                        {
                            header: 'Nama',
                            cell: (row) => (
                                <div>
                                    <p className="font-medium">{row.name}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {typeLabel(row.type)}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Nomor MoU',
                            cell: (row) => row.mou_number ?? '-',
                        },
                        {
                            header: 'Masa berlaku MoU',
                            cell: (row) =>
                                row.mou_expires_at ? (
                                    <span
                                        className={
                                            row.mouIsExpired
                                                ? 'text-rose-600'
                                                : undefined
                                        }
                                    >
                                        {formatDate(row.mou_expires_at)}
                                        {row.mouIsExpired && ' (kedaluwarsa)'}
                                    </span>
                                ) : (
                                    '-'
                                ),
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
                                                    `Hapus mitra "${row.name}"?`,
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
                            {editing ? `Ubah: ${editing.name}` : 'Tambah Mitra'}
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
                                            name="name"
                                            label="Nama mitra"
                                            defaultValue={editing?.name}
                                            error={errors.name}
                                            required
                                            className="sm:col-span-2"
                                        />
                                        <SelectField
                                            name="type"
                                            label="Jenis mitra"
                                            defaultValue={
                                                editing?.type ?? 'lsp'
                                            }
                                            options={types}
                                            error={errors.type}
                                        />
                                    </div>
                                    <TextField
                                        name="website"
                                        label="Situs web"
                                        type="url"
                                        defaultValue={editing?.website}
                                        error={errors.website}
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
                                            name="mou_number"
                                            label="Nomor MoU"
                                            defaultValue={editing?.mou_number}
                                            error={errors.mou_number}
                                        />
                                        <TextField
                                            name="mou_signed_at"
                                            label="Tanggal MoU"
                                            type="date"
                                            defaultValue={
                                                editing?.mou_signed_at
                                            }
                                            error={errors.mou_signed_at}
                                        />
                                        <TextField
                                            name="mou_expires_at"
                                            label="Berlaku sampai"
                                            type="date"
                                            defaultValue={
                                                editing?.mou_expires_at
                                            }
                                            error={errors.mou_expires_at}
                                        />
                                    </div>
                                    <TextAreaField
                                        name="mou_scope"
                                        label="Ruang lingkup MoU"
                                        rows={3}
                                        defaultValue={editing?.mou_scope}
                                        error={errors.mou_scope}
                                    />
                                    <div className="flex flex-wrap items-end gap-6">
                                        <TextField
                                            name="sort_order"
                                            label="Urutan"
                                            type="number"
                                            min={0}
                                            defaultValue={
                                                editing?.sort_order ?? 0
                                            }
                                            error={errors.sort_order}
                                        />
                                        <CheckboxField
                                            name="is_published"
                                            label="Tampilkan di halaman mitra"
                                            defaultChecked={
                                                editing?.is_published ?? true
                                            }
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

PartnerIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Mitra', href: '/admin/mitra' },
        ]}
    >
        {page}
    </AppLayout>
);
