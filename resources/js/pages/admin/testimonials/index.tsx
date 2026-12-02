import { Form, Head } from '@inertiajs/react';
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
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { destroy, store, update } from '@/routes/admin/testimonials';
import { layout, text } from '@/lib/theme';
import { hapus } from '@/lib/kirim';

interface Testimonial {
    id: number;
    name: string;
    job_title: string | null;
    company_name: string | null;
    content: string;
    video_url: string | null;
    rating: number | null;
    training_scheme_id: number | null;
    schemeName: string | null;
    is_published: boolean;
    sort_order: number;
}

export default function TestimonialIndex({
    testimonials,
    schemes,
}: {
    testimonials: Testimonial[];
    schemes: { id: number; name: string }[];
}) {
    const [editing, setEditing] = useState<Testimonial | null>(null);
    const [creating, setCreating] = useState(false);

    const closeAll = () => {
        setEditing(null);
        setCreating(false);
    };

    return (
        <>
            <Head title="Testimoni" />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>Testimoni</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {testimonials.length} testimoni alumni
                        </p>
                    </div>
                    <Button
                        onClick={() => {
                            setCreating(true);
                            setEditing(null);
                        }}
                    >
                        Tambah Testimoni
                    </Button>
                </div>

                {(creating || editing) && (
                    <PanelFormulir
                        judul={
                            editing
                                ? `Ubah testimoni: ${editing.name}`
                                : 'Tambah Testimoni'
                        }
                        anakKunci={editing?.id ?? 'baru'}
                    >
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
                                            label="Nama"
                                            defaultValue={editing?.name}
                                            error={errors.name}
                                            required
                                        />
                                        <TextField
                                            name="job_title"
                                            label="Jabatan"
                                            defaultValue={editing?.job_title}
                                            error={errors.job_title}
                                        />
                                        <TextField
                                            name="company_name"
                                            label="Perusahaan"
                                            defaultValue={editing?.company_name}
                                            error={errors.company_name}
                                        />
                                    </div>
                                    <TextAreaField
                                        name="content"
                                        label="Isi testimoni"
                                        rows={4}
                                        defaultValue={editing?.content}
                                        error={errors.content}
                                        required
                                    />

                                    {/*
                                        Tautan video, bukan sematan HTML.
                                        Pemutar dibangun server dari tautan
                                        ini, sehingga tidak ada iframe yang
                                        perlu melewati formulir — dan tidak
                                        ada yang dihadang penyaring hosting.
                                    */}
                                    <TextField
                                        name="video_url"
                                        label="Tautan video (opsional)"
                                        defaultValue={editing?.video_url ?? ''}
                                        error={errors.video_url}
                                    />
                                    <p className="-mt-2 text-xs text-ds-ink-faint">
                                        Tempel tautan dari bilah alamat:
                                        https://youtu.be/… atau
                                        https://drive.google.com/file/d/…
                                    </p>

                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <SelectField
                                            name="training_scheme_id"
                                            label="Skema pelatihan"
                                            defaultValue={
                                                editing?.training_scheme_id
                                            }
                                            placeholder="Umum (tanpa skema)"
                                            options={schemes.map((s) => ({
                                                value: s.id,
                                                label: s.name,
                                            }))}
                                            error={errors.training_scheme_id}
                                        />
                                        <TextField
                                            name="rating"
                                            label="Rating (1-5)"
                                            type="number"
                                            min={1}
                                            max={5}
                                            defaultValue={editing?.rating}
                                            error={errors.rating}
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
                                    <CheckboxField
                                        name="is_published"
                                        label="Tampilkan di situs publik"
                                        defaultChecked={
                                            editing?.is_published ?? false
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
                    rows={testimonials}
                    rowKey={(row) => row.id}
                    empty="Belum ada testimoni."
                    columns={[
                        {
                            header: 'Pemberi',
                            cell: (row) => (
                                <div>
                                    <p className="font-medium">{row.name}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {[row.job_title, row.company_name]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Isi',
                            cell: (row) => (
                                <p className="line-clamp-2 max-w-md text-xs text-muted-foreground">
                                    {row.content}
                                </p>
                            ),
                        },
                        {
                            header: 'Skema',
                            cell: (row) => row.schemeName ?? 'Umum',
                        },
                        {
                            header: 'Rating',
                            cell: (row) =>
                                row.rating ? `${row.rating}/5` : '-',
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
                                                    `Hapus testimoni dari ${row.name}?`,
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

TestimonialIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Testimoni', href: '/admin/testimoni' },
        ]}
    >
        {page}
    </AppLayout>
);
