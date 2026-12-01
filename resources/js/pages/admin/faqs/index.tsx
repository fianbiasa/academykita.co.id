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
import { destroy, store, update } from '@/routes/admin/faqs';
import { layout, surface, text } from '@/lib/theme';

interface Faq {
    id: number;
    group: string;
    question: string;
    answer: string;
    sort_order: number;
    is_published: boolean;
}

export default function FaqIndex({
    faqs,
    groups,
}: {
    faqs: Faq[];
    groups: { value: string; label: string }[];
}) {
    const [editing, setEditing] = useState<Faq | null>(null);
    const [creating, setCreating] = useState(false);
    const groupLabel = (value: string) =>
        groups.find((g) => g.value === value)?.label ?? value;

    const closeAll = () => {
        setEditing(null);
        setCreating(false);
    };

    return (
        <>
            <Head title="FAQ" />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>Pertanyaan Umum</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {faqs.length} pertanyaan
                        </p>
                    </div>
                    <Button
                        onClick={() => {
                            setCreating(true);
                            setEditing(null);
                        }}
                    >
                        Tambah FAQ
                    </Button>
                </div>

                <DataTable
                    rows={faqs}
                    rowKey={(row) => row.id}
                    empty="Belum ada FAQ."
                    columns={[
                        {
                            header: 'Kelompok',
                            cell: (row) => (
                                <StatusBadge label={groupLabel(row.group)} />
                            ),
                        },
                        {
                            header: 'Pertanyaan',
                            cell: (row) => (
                                <div className="max-w-xl">
                                    <p className="font-medium">
                                        {row.question}
                                    </p>
                                    <p className="line-clamp-2 text-xs text-muted-foreground">
                                        {row.answer}
                                    </p>
                                </div>
                            ),
                        },
                        { header: 'Urutan', cell: (row) => row.sort_order },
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
                                            if (confirm('Hapus FAQ ini?')) {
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
                            {editing ? 'Ubah FAQ' : 'Tambah FAQ'}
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
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <SelectField
                                            name="group"
                                            label="Kelompok"
                                            defaultValue={
                                                editing?.group ?? 'umum'
                                            }
                                            options={groups}
                                            error={errors.group}
                                        />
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
                                    </div>
                                    <TextField
                                        name="question"
                                        label="Pertanyaan"
                                        defaultValue={editing?.question}
                                        error={errors.question}
                                        required
                                    />
                                    <TextAreaField
                                        name="answer"
                                        label="Jawaban"
                                        rows={4}
                                        defaultValue={editing?.answer}
                                        error={errors.answer}
                                        required
                                    />
                                    <CheckboxField
                                        name="is_published"
                                        label="Tampilkan di halaman FAQ"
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
                    </section>
                )}
            </div>
        </>
    );
}

FaqIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'FAQ', href: '/admin/faq' },
        ]}
    >
        {page}
    </AppLayout>
);
